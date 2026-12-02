<?php
declare(strict_types=1);
namespace App\Tests\Integration;
use App\Service\{LoadDemo, RecordScreen};
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
final class OfficeTest extends WebTestCase
{
    private $client;
    private EntityManagerInterface $em;
    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->client->disableReboot();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        self::assertSame('emc_mediatheque_test', $this->em->getConnection()->getDatabase());
        $this->em->getConnection()->beginTransaction();
        (new LoadDemo($this->em))->load(new \DateTimeImmutable('2026-12-02'));
        $this->login();
    }
    private function login(): void
    {
        $account = new \App\Entity\Account('testadmin', password_hash('test-only-password', PASSWORD_DEFAULT), \App\Enum\AccountRole::Admin);
        $this->em->persist($account); $this->em->flush();
        $this->client->loginUser($account);
    }
    protected function tearDown(): void
    {
        $db = $this->em->getConnection();
        if ($db->isTransactionActive()) { $db->rollBack(); }
        parent::tearDown();
    }
    public function testAllScreensAndFormsRender(): void
    {
        foreach (array_keys(RecordScreen::TYPES) as $type) {
            $this->client->request('GET', '/office/'.$type);
            self::assertResponseIsSuccessful();
            if ($type !== 'loans') {
                $this->client->request('GET', '/office/'.$type.'/edit/0');
                self::assertResponseIsSuccessful();
            }
        }
    }
    public function testCreateEditDeleteAndValidation(): void
    {
        $this->post('libraries', 0, ['code'=>'WEB','name'=>'Bibliothèque Web']);
        self::assertResponseRedirects('/office/libraries');
        $item = $this->em->getRepository(RecordScreen::TYPES['libraries'])->findOneBy(['code'=>'WEB']);
        $id = $item->getId();
        $this->post('libraries', $id, ['code'=>'WEB','name'=>'Nom modifié']);
        self::assertResponseRedirects();
        self::assertSame('Nom modifié', $this->em->getConnection()->fetchOne('SELECT name FROM library WHERE id = ?', [$id]));
        $this->post('libraries', $id, ['code'=>'','name'=>'Erreur']);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('Nom modifié', $this->em->getConnection()->fetchOne('SELECT name FROM library WHERE id = ?', [$id]));
    }
    private function post(string $type, int $id, array $values): void
    {
        $page = $this->client->request('GET', '/office/'.$type.'/edit/'.$id);
        $values['_token'] = $page->filter('input[name="_token"]')->attr('value');
        $this->client->request('POST', '/office/'.$type.'/save/'.$id, $values);
    }
    public function testDeleteAndCsrfProtection(): void
    {
        $this->post('libraries', 0, ['code'=>'DEL','name'=>'À supprimer']);
        $id = $this->em->getRepository(RecordScreen::TYPES['libraries'])->findOneBy(['code'=>'DEL'])->getId();
        $page = $this->client->request('GET', '/office/libraries');
        $token = $page->filter('input[name="_token"]')->first()->attr('value');
        $this->client->request('POST', '/office/libraries/delete/'.$id, ['_token'=>$token]);
        self::assertResponseRedirects();
        self::assertNull($this->em->find(RecordScreen::TYPES['libraries'], $id));
        $this->client->request('POST', '/office/libraries/save/0', ['code'=>'BAD','name'=>'Refus']);
        self::assertResponseStatusCodeSame(403);
    }
    public function testReferencedDeletionIsRejected(): void
    {
        $page = $this->client->request('GET', '/office/libraries');
        $token = $page->filter('input[name="_token"]')->first()->attr('value');
        $id = $this->em->getRepository(RecordScreen::TYPES['libraries'])->findOneBy(['code'=>'NORD'])->getId();
        $this->client->request('POST', '/office/libraries/delete/'.$id, ['_token'=>$token]);
        self::assertResponseStatusCodeSame(422);
    }

    #[DataProvider('records')]
    public function testRecordLifecycle(string $type, array $values): void
    {
        $values = array_map(fn ($v) => str_starts_with($v, '@') ? $this->em->getRepository(RecordScreen::TYPES[substr($v, 1)])->findOneBy([])->getId().'' : $v, $values);
        $this->post($type, 0, $values);
        self::assertResponseRedirects();
        $table = $this->em->getClassMetadata(RecordScreen::TYPES[$type])->getTableName();
        $id = (int) $this->em->getConnection()->fetchOne('SELECT MAX(id) FROM '.$table);
        $this->post($type, $id, $values);
        self::assertResponseRedirects();
        $this->removeRow($type, $id);
        self::assertResponseRedirects();
        self::assertFalse($this->em->getConnection()->fetchOne('SELECT id FROM '.$table.' WHERE id = ?', [$id]));
    }

    public static function records(): iterable
    {
        yield ['libraries', ['code'=>'WEBROW','name'=>'Site Web']];
        yield ['works', ['title'=>'Œuvre Web','kind'=>'comic']];
        yield ['editions', ['work'=>'@works','isbn'=>'','publisher'=>'Web','year'=>'2026']];
        yield ['copies', ['edition'=>'@editions','library'=>'@libraries','inventoryCode'=>'WEBROW','physicalCondition'=>'good']];
        yield ['contributors', ['name'=>'Contributeur Web']];
        yield ['contributions', ['edition'=>'@editions','contributor'=>'@contributors','role'=>'illustrator']];
        yield ['plans', ['code'=>'WEBROW','name'=>'Web','maxLoans'=>'2','loanDays'=>'7']];
        yield ['members', ['number'=>'WEBROW','name'=>'Membre Web','plan'=>'@plans','startsOn'=>'2026-01-01','expiresOn'=>'2026-12-31']];
    }

    private function removeRow(string $type, int $id): void
    {
        $page = $this->client->request('GET', '/office/'.$type.'/edit/'.$id);
        $this->client->request('POST', '/office/'.$type.'/delete/'.$id, ['_token'=>$page->filter('input[name="_token"]')->attr('value')]);
    }

    public function testDuplicateIdentifierIsRejected(): void
    {
        $this->post('libraries', 0, ['code'=>'NORD','name'=>'Doublon']);
        self::assertResponseStatusCodeSame(422);
    }

    public function testBorrowAndReturnThroughBrowser(): void
    {
        $page = $this->client->request('GET', '/office/loans');
        $token = $page->filter('input[name="_token"]')->first()->attr('value');
        $member = $this->em->getRepository(RecordScreen::TYPES['members'])->findOneBy(['number'=>'DEMO-021'])->getId();
        $copy = $this->em->getRepository(RecordScreen::TYPES['copies'])->findOneBy(['inventoryCode'=>'N-015-A'])->getId();
        $this->client->request('POST', '/borrow', ['_token'=>$token,'member'=>(string)$member,'copy'=>(string)$copy]);
        self::assertResponseRedirects();
        $id = $this->em->getConnection()->fetchOne('SELECT MAX(id) FROM loan');
        $this->client->request('POST', '/return/'.$id, ['_token'=>$token]);
        self::assertResponseRedirects();
        self::assertNotFalse($this->em->getConnection()->fetchOne('SELECT returned_on FROM loan WHERE id = ?', [$id]));
    }

    #[DataProvider('invalidRecords')]
    public function testRejectsMalformedFields(string $type, array $values): void
    {
        $values = array_map(fn ($v) => str_starts_with($v, '@') ? $this->em->getRepository(RecordScreen::TYPES[substr($v, 1)])->findOneBy([])->getId().'' : $v, $values);
        $this->post($type, 0, $values);
        self::assertResponseStatusCodeSame(422);
    }
    public function testLoanedCopyCannotBeChangedThroughCatalogue(): void
    {
        $copy=$this->em->getRepository(RecordScreen::TYPES['copies'])->findOneBy(['inventoryCode'=>'N-006-A']);
        $this->post('copies',$copy->getId(),['edition'=>(string)$copy->getEdition()->getId(),
            'library'=>(string)$copy->getLibrary()->getId(),'inventoryCode'=>'TAMPER','physicalCondition'=>'lost']);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('good',$this->em->getConnection()->fetchOne('SELECT physical_condition FROM copy WHERE id = ?',[$copy->getId()]));
    }

    public static function invalidRecords(): iterable
    {
        yield ['works', ['title'=>'Essai','kind'=>'unknown']];
        yield ['plans', ['code'=>'BAD','name'=>'Essai','maxLoans'=>'abc','loanDays'=>'7']];
        yield ['members', ['number'=>'BAD','name'=>'Essai','plan'=>'@plans','startsOn'=>'2026-02-30','expiresOn'=>'2026-12-31']];
        yield ['editions', ['work'=>'2147483647','isbn'=>'','publisher'=>'Essai','year'=>'2026']];
    }

    public function testReservationAndTransferBrowserFlow(): void
    {
        $page = $this->client->request('GET', '/reservations');
        self::assertResponseIsSuccessful();
        $token = $page->filter('input[name="_token"]')->first()->attr('value');
        $member = $this->em->getRepository(RecordScreen::TYPES['members'])->findOneBy(['number'=>'DEMO-021']);
        $copy = $this->em->getRepository(RecordScreen::TYPES['copies'])->findOneBy(['inventoryCode'=>'N-050-A']);
        $site = $this->em->getRepository(RecordScreen::TYPES['libraries'])->findOneBy(['code'=>'SUD']);
        $this->client->request('POST', '/reservations', ['_token'=>$token,'member'=>$member->getId(),'edition'=>$copy->getEdition()->getId(),'pickup'=>$site->getId()]);
        self::assertResponseRedirects('/reservations');
        $this->receiveAndCancel($token);
    }

    private function receiveAndCancel(string $token): void
    {
        $id = $this->em->getConnection()->fetchOne('SELECT MAX(id) FROM reservation');
        $page = $this->client->request('GET', '/reservations');
        self::assertStringContainsString("Confirmer l'arrivée", $page->text());
        $this->client->request('POST', '/reservations/'.$id.'/receive', ['_token'=>$token]);
        self::assertResponseRedirects();
        self::assertSame('ready', $this->em->getConnection()->fetchOne('SELECT state FROM reservation WHERE id = ?', [$id]));
        $this->client->request('POST', '/reservations/'.$id.'/cancel', ['_token'=>$token]);
        self::assertResponseRedirects();
        self::assertSame('cancelled', $this->em->getConnection()->fetchOne('SELECT state FROM reservation WHERE id = ?', [$id]));
    }
}
