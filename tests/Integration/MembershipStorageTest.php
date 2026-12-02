<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Entity\{Member, SubscriptionPlan};
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\{ForeignKeyConstraintViolationException, NotNullConstraintViolationException, UniqueConstraintViolationException};
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class MembershipStorageTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private Connection $db;
    private SubscriptionPlan $plan;
    private Member $member;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->db = $this->em->getConnection();
        self::assertSame('emc_mediatheque_test', $this->db->getDatabase());
        $this->db->beginTransaction();
        $this->plan = new SubscriptionPlan('STD', 'Standard', 3, 21);
        $this->member = $this->newMember('M-001');
        $this->em->persist($this->plan);
        $this->em->persist($this->member);
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        if (isset($this->db) && $this->db->isTransactionActive()) {
            $this->db->rollBack();
        }
        parent::tearDown();
    }

    private function newMember(string $number, ?SubscriptionPlan $plan = null): Member
    {
        return new Member($number, 'Adhérent Démo — عضو تجريبي', $plan ?? $this->plan,
            new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-12-31'));
    }

    public function testHydratesMemberAndDates(): void
    {
        $id = $this->member->getId();
        $this->em->clear();
        $member = $this->em->find(Member::class, $id);
        self::assertSame('M-001', $member->getNumber());
        self::assertSame('Adhérent Démo — عضو تجريبي', $member->getName());
        self::assertSame('2026-01-01', $member->getStartsOn()->format('Y-m-d'));
        self::assertSame('2026-12-31', $member->getExpiresOn()->format('Y-m-d'));
        self::assertSame('STD', $member->getPlan()->getCode());
        self::assertTrue($member->isActiveOn(new \DateTimeImmutable('2026-12-31 23:59:59')));
        self::assertFalse($member->isActiveOn(new \DateTimeImmutable('2027-01-01')));
    }

    public function testHydratesPlanSettings(): void
    {
        $id = $this->plan->getId();
        $this->em->clear();
        $plan = $this->em->find(SubscriptionPlan::class, $id);
        self::assertSame('STD', $plan->getCode());
        self::assertSame('Standard', $plan->getName());
        self::assertSame(3, $plan->getMaxLoans());
        self::assertSame(21, $plan->getLoanDays());
    }

    public function testAcceptsDistinctCodesAndHomonyms(): void
    {
        $other = new SubscriptionPlan('PLUS', 'Standard', 5, 28);
        foreach ([$other, $this->newMember('M-002'), $this->newMember('M-003', $other)] as $item) {
            $this->em->persist($item);
        }
        $this->em->flush();
        self::assertSame(2, $this->em->getRepository(SubscriptionPlan::class)->count([]));
        self::assertSame(3, $this->em->getRepository(Member::class)->count([]));
    }

    #[DataProvider('duplicates')]
    public function testRejectsDuplicateCodes(string $kind): void
    {
        $item = match ($kind) {
            'plan' => new SubscriptionPlan('STD', 'Autre formule', 5, 28),
            'member' => $this->newMember('M-001'),
        };
        $this->em->persist($item);
        $this->expectException(UniqueConstraintViolationException::class);
        $this->em->flush();
    }

    public static function duplicates(): iterable
    {
        yield ['plan'];
        yield ['member'];
    }

    #[DataProvider('invalidPlans')]
    public function testRejectsMissingPlan(?int $id, string $exception): void
    {
        $this->expectException($exception);
        $this->db->insert('library_member', ['number' => 'BAD', 'name' => 'Démo', 'plan_id' => $id,
            'starts_on' => '2026-01-01', 'expires_on' => '2026-12-31']);
    }

    public static function invalidPlans(): iterable
    {
        yield 'missing row' => [2147483647, ForeignKeyConstraintViolationException::class];
        yield 'null' => [null, NotNullConstraintViolationException::class];
    }

    public function testRejectsDeletingUsedPlan(): void
    {
        $this->expectException(ForeignKeyConstraintViolationException::class);
        $this->db->executeStatement('DELETE FROM subscription_plan WHERE id = ?', [$this->plan->getId()]);
    }

    public function testDeletesUnusedPlan(): void
    {
        $plan = new SubscriptionPlan('UNUSED', 'Sans adhérent', 1, 7);
        $this->em->persist($plan);
        $this->em->flush();
        $id = $plan->getId();
        $this->em->remove($plan);
        $this->em->flush();
        self::assertNull($this->em->find(SubscriptionPlan::class, $id));
        self::assertSame(1, $this->em->getRepository(SubscriptionPlan::class)->count([]));
    }

    public function testDeletesMemberWithoutDeletingPlan(): void
    {
        $this->em->remove($this->member);
        $this->em->flush();
        self::assertSame(0, $this->em->getRepository(Member::class)->count([]));
        self::assertSame(1, $this->em->getRepository(SubscriptionPlan::class)->count([]));
    }

    #[DataProvider('boundaries')]
    public function testStoresLimitBoundaries(int $limit): void
    {
        $plan = new SubscriptionPlan('LIMIT', 'Limite', $limit, $limit);
        $this->em->persist($plan);
        $this->em->flush();
        $id = $plan->getId();
        $this->em->clear();
        $stored = $this->em->find(SubscriptionPlan::class, $id);
        self::assertSame($limit, $stored->getMaxLoans());
        self::assertSame($limit, $stored->getLoanDays());
    }

    public static function boundaries(): iterable
    {
        yield [1];
        yield [32767];
    }
}
