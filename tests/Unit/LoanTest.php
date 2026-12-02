<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\{Copy, Edition, Library, Loan, Member, SubscriptionPlan, Work};
use App\Enum\{CopyCondition, MediaKind};
use App\Exception\InvalidLoan;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LoanTest extends TestCase
{
    private function loan(string $day = '2026-12-02', CopyCondition $condition = CopyCondition::Good): Loan
    {
        $member = new Member('M1', 'Démo', new SubscriptionPlan('STD', 'Standard', 2, 21),
            new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-12-31'));
        $copy = new Copy(new Edition(new Work('Roman', MediaKind::Book)), new Library('N', 'Nord'), 'C1', $condition);
        return new Loan($member, $copy, new \DateTimeImmutable($day));
    }

    #[DataProvider('dueDates')]
    public function testUsesPlanDurationCappedAtExpiry(string $day, string $due): void
    {
        self::assertSame($due, $this->loan($day)->getDueOn()->format('Y-m-d'));
    }

    public static function dueDates(): iterable
    {
        yield ['2026-12-02', '2026-12-23'];
        yield ['2026-12-20', '2026-12-31'];
        yield ['2026-12-31', '2026-12-31'];
        yield ['2026-01-01', '2026-01-22'];
    }

    public function testUsesDurationFromChosenPlan(): void
    {
        $member = new Member('SHORT', 'Démo', new SubscriptionPlan('SHORT', 'Court', 2, 7),
            new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-12-31'));
        $loan = new Loan($member, $this->loan()->getCopy(), new \DateTimeImmutable('2026-12-02'));
        self::assertSame('2026-12-09', $loan->getDueOn()->format('Y-m-d'));
    }

    #[DataProvider('inactiveDays')]
    public function testRejectsInactiveMembership(string $day): void
    {
        $this->expectException(InvalidLoan::class);
        $this->loan($day);
    }

    public static function inactiveDays(): iterable
    {
        yield ['2025-12-31'];
        yield ['2027-01-01'];
    }

    #[DataProvider('badConditions')]
    public function testRejectsUnlendableCopy(CopyCondition $condition): void
    {
        $this->expectException(InvalidLoan::class);
        $this->loan(condition: $condition);
    }

    public static function badConditions(): iterable
    {
        yield [CopyCondition::Lost];
        yield [CopyCondition::Damaged];
    }

    #[DataProvider('returnDays')]
    public function testAcceptsReturnAndPreservesHistory(string $day): void
    {
        $loan = $this->loan();
        $loan->returnOn(new \DateTimeImmutable($day));
        self::assertSame(substr($day, 0, 10), $loan->getReturnedOn()->format('Y-m-d'));
        self::assertSame('2026-12-23', $loan->getDueOn()->format('Y-m-d'));
        self::assertSame('C1', $loan->getCopy()->getInventoryCode());
        self::assertSame('M1', $loan->getMember()->getNumber());
    }

    public static function returnDays(): iterable
    {
        yield ['2026-12-02 23:59:59'];
        yield ['2026-12-23'];
        yield ['2027-01-10'];
    }

    public function testRejectsSecondReturn(): void
    {
        $loan = $this->loan();
        $loan->returnOn(new \DateTimeImmutable('2026-12-03'));
        $this->expectException(InvalidLoan::class);
        $loan->returnOn(new \DateTimeImmutable('2026-12-04'));
    }

    public function testRejectsReturnBeforeBorrowing(): void
    {
        $loan = $this->loan();
        $this->expectException(InvalidLoan::class);
        $loan->returnOn(new \DateTimeImmutable('2026-12-01'));
    }

    public function testRejectsUnsupportedReturnYear(): void
    {
        $loan = $this->loan();
        $this->expectException(InvalidLoan::class);
        $loan->returnOn(new \DateTimeImmutable('+10000-01-01'));
    }
}
