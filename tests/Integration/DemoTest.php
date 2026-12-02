<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Command\DemoCommand;
use App\Entity\Library;
use App\Exception\InvalidDemo;
use App\Service\LoadDemo;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class DemoTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private Connection $db;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->db = $this->em->getConnection();
        self::assertSame('emc_mediatheque_test', $this->db->getDatabase());
        $this->db->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->db) && $this->db->isTransactionActive()) { $this->db->rollBack(); }
        parent::tearDown();
    }

    public function testLoadsCompleteReproducibleDataset(): void
    {
        $tester = new CommandTester(self::getContainer()->get(DemoCommand::class));
        self::assertSame(0, $tester->execute(['--date' => '2026-12-02']));
        self::assertStringContainsString('2026-12-02', $tester->getDisplay());
        foreach (['library' => 2, 'subscription_plan' => 3, 'library_member' => 30, 'work' => 300,
            'edition' => 310, 'copy' => 620, 'contributor' => 60, 'contribution' => 444, 'loan' => 20] as $table => $count) {
            self::assertSame($count, (int) $this->db->fetchOne('SELECT COUNT(*) FROM '.$table), $table);
        }
        $this->checkCatalogue();
        $this->checkLoans();
        $this->checkMembers();
    }

    private function checkCatalogue(): void
    {
        self::assertSame(['book' => 200, 'comic' => 60, 'dvd' => 40], $this->db->fetchAllKeyValue('SELECT kind, COUNT(*) FROM work GROUP BY kind'));
        self::assertSame(10, (int) $this->db->fetchOne('SELECT COUNT(*) FROM (SELECT work_id FROM edition GROUP BY work_id HAVING COUNT(*) > 1) editions'));
        self::assertSame(2, (int) $this->db->fetchOne('SELECT COUNT(DISTINCT library_id) FROM copy'));
        self::assertSame(3, (int) $this->db->fetchOne('SELECT COUNT(DISTINCT physical_condition) FROM copy'));
        self::assertSame(4, (int) $this->db->fetchOne('SELECT COUNT(DISTINCT role) FROM contribution'));
        self::assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM edition WHERE isbn IS NOT NULL'));
    }

    private function checkLoans(): void
    {
        self::assertSame(10, (int) $this->db->fetchOne('SELECT COUNT(*) FROM loan WHERE returned_on IS NOT NULL'));
        self::assertSame(6, (int) $this->db->fetchOne("SELECT COUNT(*) FROM loan WHERE returned_on IS NULL AND due_on >= '2026-12-02'"));
        self::assertSame(4, (int) $this->db->fetchOne("SELECT COUNT(*) FROM loan WHERE returned_on IS NULL AND due_on < '2026-12-02'"));
        self::assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM loan WHERE (returned_on IS NULL) <> (active_copy_id IS NOT NULL)'));
        self::assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM loan l JOIN copy c ON l.copy_id = c.id WHERE c.physical_condition <> ?', ['good']));
        $excess = 'SELECT l.member_id FROM loan l JOIN library_member m ON l.member_id = m.id JOIN subscription_plan p ON m.plan_id = p.id
            WHERE l.returned_on IS NULL GROUP BY l.member_id, p.max_loans HAVING COUNT(*) > p.max_loans';
        self::assertSame([], $this->db->fetchFirstColumn($excess));
    }

    private function checkMembers(): void
    {
        self::assertSame(24, (int) $this->db->fetchOne("SELECT COUNT(*) FROM library_member WHERE starts_on <= '2026-12-02' AND expires_on >= '2026-12-02'"));
        self::assertSame(4, (int) $this->db->fetchOne("SELECT COUNT(*) FROM library_member WHERE expires_on < '2026-12-02'"));
        self::assertSame(2, (int) $this->db->fetchOne("SELECT COUNT(*) FROM library_member WHERE starts_on > '2026-12-02'"));
    }

    public function testRefusesExistingDataWithoutDeletingIt(): void
    {
        $this->em->persist(new Library('KEEP', 'À conserver'));
        $this->em->flush();
        try {
            (new LoadDemo($this->em))->load(new \DateTimeImmutable('2026-12-02'));
            self::fail('An occupied database must be refused.');
        } catch (InvalidDemo $error) {
            self::assertStringContainsString('empty', $error->getMessage());
        }
        self::assertSame(['KEEP'], $this->db->fetchFirstColumn('SELECT code FROM library'));
        self::assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM work'));
    }

    #[DataProvider('invalidDates')]
    public function testRejectsInvalidCommandDate(string $date): void
    {
        $tester = new CommandTester(self::getContainer()->get(DemoCommand::class));
        $this->expectException(InvalidDemo::class);
        $tester->execute(['--date' => $date]);
    }

    public static function invalidDates(): iterable
    {
        foreach (['2026-02-30', 'invalid', '2026-2-2', '1000-01-01', '9999-01-01'] as $day) { yield [$day]; }
    }
}
