<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Entity\{Copy, Edition, Library, Loan, Member, SubscriptionPlan, Work};
use App\Enum\MediaKind;
use App\Exception\InvalidLoan;
use App\Service\{BorrowCopy, ReturnCopy};
use Doctrine\DBAL\{Connection, DriverManager};
use Doctrine\DBAL\Exception\{ForeignKeyConstraintViolationException, LockWaitTimeoutException, UniqueConstraintViolationException};
use Doctrine\ORM\{EntityManager, EntityManagerInterface};
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class LoansTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private Connection $db;
    private array $items = [];
    private array $peers = [];

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->db = $this->em->getConnection();
        self::assertSame('emc_mediatheque_test', $this->db->getDatabase());
        $this->seed();
    }

    private function seed(): void
    {
        $tag = bin2hex(random_bytes(4));
        $plan = new SubscriptionPlan($tag, 'Démo', 1, 21);
        $member = fn ($n) => new Member($tag.$n, 'Démo', $plan,
            new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-12-31'));
        $library = new Library($tag, 'Nord');
        $work = new Work('Roman Démo', MediaKind::Book);
        $edition = new Edition($work);
        $this->items = [$plan, $member('A'), $member('B'), $library, $work, $edition,
            new Copy($edition, $library, $tag.'1'), new Copy($edition, $library, $tag.'2')];
        foreach ($this->items as $item) { $this->em->persist($item); }
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        foreach ($this->peers as $peer) { $peer->getConnection()->close(); }
        if (isset($this->db) && $this->db->isTransactionActive()) { $this->db->rollBack(); }
        if ($this->items !== []) {
            $this->db->executeStatement('DELETE FROM loan WHERE member_id IN (?, ?)',
                [$this->items[1]->getId(), $this->items[2]->getId()]);
            foreach (array_reverse($this->items) as $item) {
                $this->db->delete($this->em->getClassMetadata($item::class)->getTableName(), ['id' => $item->getId()]);
            }
        }
        parent::tearDown();
    }

    private function borrow(int $member = 1, int $copy = 6): Loan
    {
        return (new BorrowCopy($this->em))->borrow($this->items[$member]->getId(), $this->items[$copy]->getId(),
            new \DateTimeImmutable('2026-12-02'));
    }

    public function testPersistsLoanAndReturnThenAllowsAnotherLoan(): void
    {
        $first = $this->borrow();
        (new ReturnCopy($this->em))->returnLoan($first->getId(), new \DateTimeImmutable('2026-12-03'));
        $second = $this->borrow();
        $this->em->clear();
        self::assertSame('2026-12-03', $this->em->find(Loan::class, $first->getId())->getReturnedOn()->format('Y-m-d'));
        self::assertSame('2026-12-23', $this->em->find(Loan::class, $second->getId())->getDueOn()->format('Y-m-d'));
        self::assertNull($second->getReturnedOn());
    }

    #[DataProvider('conflicts')]
    public function testRejectsQuotaOrOccupiedCopy(int $member, int $copy, string $message): void
    {
        $this->borrow();
        $this->expectException(InvalidLoan::class);
        $this->expectExceptionMessage($message);
        $this->borrow($member, $copy);
    }

    public static function conflicts(): iterable
    {
        yield 'quota' => [1, 7, 'simultaneous loan limit'];
        yield 'copy' => [2, 6, 'already on loan'];
    }

    public function testAllowsSeveralLoansWhenPlanPermits(): void
    {
        $this->db->update('subscription_plan', ['max_loans' => 2], ['id' => $this->items[0]->getId()]);
        $this->em->refresh($this->items[0]);
        $this->borrow(1, 6);
        $this->borrow(1, 7);
        self::assertSame(2, $this->em->getRepository(Loan::class)->count(['member' => $this->items[1], 'returnedOn' => null]));
    }

    public function testDatabaseRejectsTwoActiveLoansEvenWithoutService(): void
    {
        $this->borrow();
        $this->em->persist(new Loan($this->items[2], $this->items[6], new \DateTimeImmutable('2026-12-02')));
        $this->expectException(UniqueConstraintViolationException::class);
        $this->em->flush();
    }

    #[DataProvider('conflicts')]
    public function testConcurrentBorrowingWaitsThenRejects(int $member, int $copy, string $message): void
    {
        $this->db->beginTransaction();
        $this->borrow();
        $this->assertWaits($this->peer(), $member, $copy);
        $this->db->commit();
        $this->expectException(InvalidLoan::class);
        $this->expectExceptionMessage($message);
        (new BorrowCopy($this->peer()))->borrow($this->items[$member]->getId(), $this->items[$copy]->getId(),
            new \DateTimeImmutable('2026-12-02'));
    }

    private function peer(): EntityManagerInterface
    {
        $db = DriverManager::getConnection($this->db->getParams());
        $db->executeStatement('SET SESSION innodb_lock_wait_timeout = 1');
        $peer = new EntityManager($db, $this->em->getConfiguration());
        $this->peers[] = $peer;
        return $peer;
    }

    private function assertWaits(EntityManagerInterface $peer, int $member, int $copy): void
    {
        try {
            (new BorrowCopy($peer))->borrow($this->items[$member]->getId(), $this->items[$copy]->getId(),
                new \DateTimeImmutable('2026-12-02'));
            self::fail('Concurrent borrowing must wait for the first transaction.');
        } catch (LockWaitTimeoutException) {
            self::assertTrue(true);
        }
    }

    public function testRejectsMissingLoan(): void
    {
        $this->expectException(InvalidLoan::class);
        (new ReturnCopy($this->em))->returnLoan(2147483647, new \DateTimeImmutable('2026-12-02'));
    }

    public function testRejectsMissingMember(): void
    {
        $this->expectException(InvalidLoan::class);
        (new BorrowCopy($this->em))->borrow(2147483647, $this->items[6]->getId(), new \DateTimeImmutable('2026-12-02'));
    }

    public function testRejectsMissingCopy(): void
    {
        $this->expectException(InvalidLoan::class);
        (new BorrowCopy($this->em))->borrow($this->items[1]->getId(), 2147483647, new \DateTimeImmutable('2026-12-02'));
    }

    public function testRejectsSecondReturn(): void
    {
        $loan = $this->borrow();
        $service = new ReturnCopy($this->em);
        $service->returnLoan($loan->getId(), new \DateTimeImmutable('2026-12-03'));
        $this->expectException(InvalidLoan::class);
        $service->returnLoan($loan->getId(), new \DateTimeImmutable('2026-12-04'));
    }

    #[DataProvider('historyParents')]
    public function testProtectsReturnedLoanHistory(string $table, int $index): void
    {
        $loan = $this->borrow();
        (new ReturnCopy($this->em))->returnLoan($loan->getId(), new \DateTimeImmutable('2026-12-03'));
        $this->expectException(ForeignKeyConstraintViolationException::class);
        $this->db->delete($table, ['id' => $this->items[$index]->getId()]);
    }

    public static function historyParents(): iterable
    {
        yield ['library_member', 1];
        yield ['copy', 6];
    }
}
