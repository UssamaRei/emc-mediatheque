<?php
declare(strict_types=1);
namespace App\Tests\Unit;
use App\Entity\{Reservation, Member, SubscriptionPlan, Edition, Work, Library, Copy};
use App\Enum\{MediaKind, CopyCondition, ReservationState};
use App\Exception\InvalidReservation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
final class ReservationTest extends TestCase
{
    private function fixtures(CopyCondition $condition = CopyCondition::Good): array
    {
        $day = new \DateTimeImmutable('2026-12-02');
        $member = new Member('R', 'Démo', new SubscriptionPlan('R', 'Démo', 3, 21),
            new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-12-31'));
        $edition = new Edition(new Work('Roman', MediaKind::Book)); $site = new Library('N', 'Nord');
        return [new Reservation($member, $edition, $site, $day), new Copy($edition, $site, 'C', $condition), $member, $day];
    }
    public function testHoldAndInclusiveCollectionPreserveHistory(): void
    {
        [$row, $copy, $member, $day] = $this->fixtures();
        $row->assign($copy, $day);
        $row->collect($member, $copy, $day->modify('+2 days'));
        self::assertSame(ReservationState::Collected, $row->getState());
        self::assertSame($copy, $row->getCopy());
        self::assertSame('2026-12-04', $row->getHoldUntil()->format('Y-m-d'));
    }
    #[DataProvider('unfit')]
    public function testRejectsUnfitCopies(CopyCondition $condition): void
    {
        [$row, $copy, , $day] = $this->fixtures($condition);
        $this->expectException(InvalidReservation::class); $row->assign($copy, $day);
    }
    public static function unfit(): iterable
    {
        yield [CopyCondition::Damaged]; yield [CopyCondition::Lost];
    }
    public function testRejectsOtherEdition(): void
    {
        [$row, , , $day] = $this->fixtures();
        $copy = new Copy(new Edition(new Work('Autre', MediaKind::Book)), new Library('S', 'Sud'), 'OTHER');
        $this->expectException(InvalidReservation::class); $row->assign($copy, $day);
    }
    public function testCannotExpireOnLastPickupDay(): void
    {
        [$row, $copy, , $day] = $this->fixtures(); $row->assign($copy, $day);
        $this->expectException(InvalidReservation::class); $row->expire($day->modify('+2 days'));
    }
    public function testRejectsLateCollection(): void
    {
        [$row, $copy, $member, $day] = $this->fixtures(); $row->assign($copy, $day);
        $this->expectException(InvalidReservation::class); $row->collect($member, $copy, $day->modify('+3 days'));
    }
    public function testRejectsWrongMember(): void
    {
        [$row, $copy, , $day] = $this->fixtures(); $row->assign($copy, $day);
        [, , $other] = $this->fixtures();
        $this->expectException(InvalidReservation::class); $row->collect($other, $copy, $day);
    }
    public function testRejectsDoubleAllocation(): void
    {
        [$row, $copy, , $day] = $this->fixtures(); $row->assign($copy, $day);
        $this->expectException(InvalidReservation::class); $row->assign($copy, $day);
    }
    public function testRejectsAllocationBeforeRequest(): void
    {
        [$row, $copy, , $day] = $this->fixtures();
        $this->expectException(InvalidReservation::class); $row->assign($copy, $day->modify('-1 day'));
    }
    public function testCannotCollectWaitingRequest(): void
    {
        [$row, $copy, $member, $day] = $this->fixtures();
        $this->expectException(InvalidReservation::class); $row->collect($member, $copy, $day);
    }

    public function testRejectsWrongCopy(): void
    {
        [$row, $copy, $member, $day] = $this->fixtures(); $row->assign($copy, $day);
        [, $other] = $this->fixtures();
        $this->expectException(InvalidReservation::class); $row->collect($member, $other, $day);
    }
}
