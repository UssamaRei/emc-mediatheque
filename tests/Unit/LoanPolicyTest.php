<?php
declare(strict_types=1);
namespace App\Tests\Unit;
use App\Entity\{Loan, Member, SubscriptionPlan, Work, Edition, Copy, Library};
use App\Enum\{CopyCondition, MediaKind};
use App\Exception\InvalidLoan;
use PHPUnit\Framework\TestCase;
final class LoanPolicyTest extends TestCase
{
    private function loan(string $day = '2026-12-02'): Loan
    {
        $member = new Member('P', 'Démo', new SubscriptionPlan('P', 'Plan', 3, 21),
            new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-12-31'));
        return new Loan($member, new Copy(new Edition(new Work('Livre', MediaKind::Book)), new Library('P', 'Site'), 'P'),
            new \DateTimeImmutable($day));
    }
    public function testRenewalExtendsAndCapsAtMembershipExpiry(): void
    {
        $loan = $this->loan(); $loan->renew(new \DateTimeImmutable('2026-12-10'));
        self::assertSame('2026-12-31', $loan->getDueOn()->format('Y-m-d'));
        self::assertSame(1, $loan->getRenewals());
        $this->expectException(InvalidLoan::class); $loan->renew(new \DateTimeImmutable('2026-12-11'));
    }
    public function testCannotRenewOverdueLoan(): void
    {
        $this->expectException(InvalidLoan::class); $this->loan()->renew(new \DateTimeImmutable('2026-12-24'));
    }
    public function testCannotRenewReturnedLoan(): void
    {
        $loan = $this->loan(); $loan->returnOn(new \DateTimeImmutable('2026-12-03'));
        $this->expectException(InvalidLoan::class); $loan->renew(new \DateTimeImmutable('2026-12-04'));
    }
    public function testCannotExtendBeyondMembership(): void
    {
        $this->expectException(InvalidLoan::class); $this->loan('2026-12-31')->renew(new \DateTimeImmutable('2026-12-31'));
    }
    public function testLateFeeStartsAfterDueDayAndIsCapped(): void
    {
        $loan = $this->loan();
        self::assertSame(0, $loan->penaltyCents(new \DateTimeImmutable('2026-12-23')));
        self::assertSame(100, $loan->penaltyCents(new \DateTimeImmutable('2026-12-24')));
        self::assertSame(5000, $loan->penaltyCents(new \DateTimeImmutable('2027-12-31')));
    }
    public function testReturnStopsAccrual(): void
    {
        $loan = $this->loan(); $loan->returnOn(new \DateTimeImmutable('2026-12-26'));
        self::assertSame(300, $loan->penaltyCents(new \DateTimeImmutable('2027-12-31')));
    }
    public function testLossAndDamageCloseLoanAndCharge(): void
    {
        foreach ([CopyCondition::Lost, CopyCondition::Damaged] as $condition) {
            $loan = $this->loan(); $loan->report($condition, new \DateTimeImmutable('2026-12-24'));
            self::assertSame($condition, $loan->getCopy()->getCondition());
            self::assertNotNull($loan->getReturnedOn());
            self::assertSame($condition === CopyCondition::Lost ? 20100 : 5100, $loan->penaltyCents(new \DateTimeImmutable('2026-12-25')));
        }
    }
    public function testGoodConditionCannotBeReportedAsIncident(): void
    {
        $this->expectException(InvalidLoan::class); $this->loan()->report(CopyCondition::Good, new \DateTimeImmutable('2026-12-02'));
    }
    public function testCalendarDatesCannotBeExtendedThroughTimezoneOffsets(): void
    {
        $member=new Member('ZONE','Démo',new SubscriptionPlan('ZONE','Plan',3,21),
            new \DateTimeImmutable('2026-01-01'),new \DateTimeImmutable('2026-12-23T00:00:00-10:00'));
        $loan=new Loan($member,$this->loan()->getCopy(),new \DateTimeImmutable('2026-12-02T00:00:00+01:00'));
        $this->expectException(InvalidLoan::class);$loan->renew(new \DateTimeImmutable('2026-12-10'));
    }
}
