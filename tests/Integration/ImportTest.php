<?php
declare(strict_types=1);
namespace App\Tests\Integration;
use App\Service\{OpenLibrary,ImportBooks};
use App\Entity\{Edition,Work,Contribution};
use App\Exception\InvalidImport;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
final class ImportTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    protected function setUp(): void
    {
        self::bootKernel();$this->em=self::getContainer()->get(EntityManagerInterface::class);
        self::assertSame('emc_mediatheque_test',$this->em->getConnection()->getDatabase());
        $this->em->getConnection()->beginTransaction();
    }
    protected function tearDown(): void
    {
        if($this->em->getConnection()->isTransactionActive()){$this->em->getConnection()->rollBack();}
        parent::tearDown();
    }
    public function testBatchImportsMetadataAndPreservesExistingEdits(): void
    {
        $data=['ISBN:9780306406157'=>['title'=>'Import vérifié','authors'=>[['name'=>'Auteur Exemple']],
            'publishers'=>[['name'=>'Éditeur Exemple']],'publish_date'=>'1981',
            'cover'=>['medium'=>'https://covers.openlibrary.org/b/id/123-M.jpg']]];
        $client=new MockHttpClient(new MockResponse(json_encode($data)));
        $service=new ImportBooks($this->em,new OpenLibrary($client));
        $reports=$service->import("0-306-40615-2\n9780804429573");
        self::assertCount(2,$reports);
        $this->checkImportedEdition();
        $service->import('9780306406157');self::assertSame(1,$client->getRequestsCount());
        self::assertSame(1,$this->em->getRepository(Work::class)->count([]));
    }
    private function checkImportedEdition(): void
    {
        $book=$this->em->getRepository(Edition::class)->findOneBy(['isbn'=>'9780306406157']);
        self::assertSame(1981,$book->getYear());self::assertNotNull($book->getCoverUrl());
        self::assertSame(1,$this->em->getRepository(Contribution::class)->count([]));
    }
    public function testMissingOptionalMetadataDoesNotInventValues(): void
    {
        $service=new ImportBooks($this->em,new OpenLibrary(new MockHttpClient(new MockResponse(json_encode([
            'ISBN:9780306406157'=>['title'=>'Sans métadonnées','cover'=>['medium'=>'https://evil.test/x']]])))));
        $service->import('9780306406157');
        $book=$this->em->getRepository(Edition::class)->findOneBy(['isbn'=>'9780306406157']);
        self::assertNull($book->getPublisher());self::assertNull($book->getYear());self::assertNull($book->getCoverUrl());
    }
    public function testUnavailableApiLeavesDatabaseUnchanged(): void
    {
        $service=new ImportBooks($this->em,new OpenLibrary(new MockHttpClient(new MockResponse('', ['http_code'=>503]))));
        $this->expectException(InvalidImport::class);$service->import('9780306406157');
    }
    public function testInvalidJsonIsRejected(): void
    {
        $api=new OpenLibrary(new MockHttpClient(new MockResponse('invalid')));
        $this->expectException(InvalidImport::class);$api->fetch(['9780306406157']);
    }
    public function testEmptyBatchIsRejected(): void
    {
        $service=new ImportBooks($this->em,new OpenLibrary(new MockHttpClient()));
        $this->expectException(InvalidImport::class);$service->import('');
    }
}
