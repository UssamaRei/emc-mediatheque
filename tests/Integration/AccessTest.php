<?php
declare(strict_types=1);
namespace App\Tests\Integration;
use App\Entity\{Account, Member};
use App\Enum\AccountRole;
use App\Service\LoadDemo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
final class AccessTest extends WebTestCase
{
    private $client;
    private EntityManagerInterface $em;
    private array $accounts;
    protected function setUp(): void
    {
        $this->client=self::createClient(); $this->client->disableReboot();
        $this->em=self::getContainer()->get(EntityManagerInterface::class);
        self::assertSame('emc_mediatheque_test',$this->em->getConnection()->getDatabase());
        $this->em->getConnection()->beginTransaction();
        (new LoadDemo($this->em))->load(new \DateTimeImmutable('2026-12-02'));
        $this->accounts=[];
        foreach(AccountRole::cases() as $role){$this->addAccount($role);}
        $this->em->flush();
    }
    private function addAccount(AccountRole $role): void
    {
        $member=$role===AccountRole::Member?$this->em->getRepository(Member::class)->findOneBy(['number'=>'DEMO-021']):null;
        $account=new Account($role->value,password_hash('testing-password-only',PASSWORD_BCRYPT,['cost'=>4]),$role,$member);
        $this->em->persist($account); $this->accounts[$role->value]=$account;
    }
    protected function tearDown(): void
    {
        if($this->em->getConnection()->isTransactionActive()){$this->em->getConnection()->rollBack();}
        parent::tearDown();
    }
    public function testPublicCatalogueAndAnonymousOfficeProtection(): void
    {
        $this->client->request('GET','/catalogue?q=Agadir'); self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main','30 œuvres');
        $this->client->request('GET','/office/works'); self::assertResponseRedirects('/login');
    }
    public function testMemberCannotAccessStaffAndCannotAlterOthers(): void
    {
        $this->client->loginUser($this->accounts['member']);
        $page=$this->client->request('GET','/member'); self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1','Adhérent Démo 21');
        $token=$page->filter('input[name="_token"]')->first()->attr('value');
        $other=$this->em->getConnection()->fetchOne('SELECT MIN(id) FROM loan');
        $this->client->request('POST','/member/renew/'.$other,['_token'=>$token]); self::assertResponseStatusCodeSame(403);
        $this->client->request('GET','/office/works'); self::assertResponseStatusCodeSame(403);
    }
    public function testLibrarianCannotDeleteOrChangePlans(): void
    {
        $this->client->loginUser($this->accounts['librarian']);
        $this->client->request('GET','/dashboard'); self::assertResponseIsSuccessful();
        $page=$this->client->request('GET','/office/plans/edit/0');
        $token=$page->filter('input[name="_token"]')->attr('value');
        $this->client->request('POST','/office/plans/save/0',['_token'=>$token,'code'=>'NO','name'=>'NO','maxLoans'=>'2','loanDays'=>'7']);
        self::assertResponseStatusCodeSame(403);
        $this->client->request('POST','/office/works/delete/1',['_token'=>$token]); self::assertResponseStatusCodeSame(403);
    }
    public function testRealLoginWithCorrectPassword(): void
    {
        $page=$this->client->request('GET','/login');
        $form=$page->selectButton('Se connecter')->form(['_username'=>'admin','_password'=>'testing-password-only']);
        $this->client->submit($form); self::assertResponseRedirects();
        $this->client->request('GET','/dashboard'); self::assertResponseIsSuccessful();
    }
    public function testWrongPasswordIsRejected(): void
    {
        $page=$this->client->request('GET','/login');
        $this->client->submit($page->selectButton('Se connecter')->form(['_username'=>'admin','_password'=>'wrong']));
        self::assertResponseRedirects('/login');
        $this->client->request('GET','/dashboard'); self::assertResponseRedirects('/login');
    }
    public function testPublicDetailsShowBibliographicContributors(): void
    {
        $work=$this->em->getRepository(\App\Entity\Work::class)->findOneBy([]);
        $this->client->request('GET','/catalogue/'.$work->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main','Contributeur Démo');
    }
    public function testMemberReservationCannotImpersonateAnotherMember(): void
    {
        $this->client->loginUser($this->accounts['member']);
        $page=$this->client->request('GET','/member');
        $token=$page->filter('input[name="_token"]')->first()->attr('value');
        $edition=$this->em->getConnection()->fetchOne('SELECT MIN(id) FROM edition');
        $site=$this->em->getConnection()->fetchOne('SELECT MIN(id) FROM library');
        $this->client->request('POST','/member/reserve',['_token'=>$token,'edition'=>$edition,'pickup'=>$site,'member'=>2147483647]);
        self::assertResponseRedirects('/member');
        self::assertSame($this->accounts['member']->getMember()->getId(),(int)$this->em->getConnection()->fetchOne('SELECT member_id FROM reservation'));
        $id=$this->em->getConnection()->fetchOne('SELECT id FROM reservation');
        $this->client->request('POST','/member/cancel/'.$id,['_token'=>$token]);self::assertResponseRedirects('/member');
    }
}
