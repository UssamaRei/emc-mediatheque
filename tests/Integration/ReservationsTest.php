<?php
declare(strict_types=1);
namespace App\Tests\Integration;
use App\Entity\{Library, Work, Edition, Copy, Member, SubscriptionPlan, Reservation};
use App\Enum\{MediaKind, ReservationState};
use App\Exception\InvalidReservation;
use App\Service\{ReserveEdition, AllocateReservation, CancelReservation, ReceiveReservation, BorrowCopy, ReturnCopy};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
final class ReservationsTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private array $items;
    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        self::assertSame('emc_mediatheque_test', $this->em->getConnection()->getDatabase());
        $this->em->getConnection()->beginTransaction();
        $this->seed();
    }
    private function seed(): void
    {
        $plan = new SubscriptionPlan('QUEUE', 'File', 3, 21);
        $member = fn ($n) => new Member($n, 'Démo', $plan, $this->day('2026-01-01'), $this->day('2026-12-31'));
        $north = new Library('QN', 'Nord'); $south = new Library('QS', 'Sud');
        $work = new Work('Roman file', MediaKind::Book); $edition = new Edition($work);
        $this->items = [$plan, $member('Q1'), $member('Q2'), $member('Q3'), $north, $south, $work, $edition,
            new Copy($edition, $north, 'Q-COPY')];
        foreach ($this->items as $item) { $this->em->persist($item); }
        $this->em->flush();
    }
    protected function tearDown(): void
    {
        $db = $this->em->getConnection();
        if ($db->isTransactionActive()) { $db->rollBack(); }
        parent::tearDown();
    }
    private function day(string $day = '2026-12-02'): \DateTimeImmutable { return new \DateTimeImmutable($day); }
    private function reserve(int $member = 2, int $site = 4): Reservation
    {
        return (new ReserveEdition($this->em))->reserve($this->items[$member]->getId(), $this->items[7]->getId(),
            $this->items[$site]->getId(), $this->day());
    }
    private function borrow(int $member = 1): \App\Entity\Loan
    {
        return (new BorrowCopy($this->em))->borrow($this->items[$member]->getId(), $this->items[8]->getId(), $this->day());
    }
    public function testReturnAllocatesFirstRequestAndPickupCollectsIt(): void
    {
        $loan = $this->borrow(); $first = $this->reserve(2); $second = $this->reserve(3);
        self::assertSame(ReservationState::Waiting, $first->getState());
        (new ReturnCopy($this->em))->returnLoan($loan->getId(), $this->day());
        self::assertSame(ReservationState::Ready, $first->getState());
        self::assertSame(ReservationState::Waiting, $second->getState());
        self::assertSame('2026-12-04', $first->getHoldUntil()->format('Y-m-d'));
        $this->borrow(2);
        self::assertSame(ReservationState::Collected, $first->getState());
    }
    public function testAnotherMemberCannotTakeHeldCopy(): void
    {
        $this->reserve(2);
        $this->expectException(InvalidReservation::class);
        $this->borrow(3);
    }
    public function testExpiryAdvancesQueueAfterLastInclusiveDay(): void
    {
        $first = $this->reserve(2); $second = $this->reserve(3);
        $queue = new AllocateReservation($this->em);
        $queue->refresh($this->items[7]->getId(), $this->day('2026-12-04'));
        self::assertSame(ReservationState::Ready, $first->getState());
        $queue->refresh($this->items[7]->getId(), $this->day('2026-12-05'));
        self::assertSame(ReservationState::Expired, $first->getState());
        self::assertSame(ReservationState::Ready, $second->getState());
    }
    public function testCancellationReallocatesAndAllowsNewRequest(): void
    {
        $first = $this->reserve(2); $second = $this->reserve(3);
        (new CancelReservation($this->em))->cancel($first->getId(), $this->day());
        self::assertSame(ReservationState::Cancelled, $first->getState());
        self::assertSame(ReservationState::Ready, $second->getState());
        self::assertSame(ReservationState::Waiting, $this->reserve(2)->getState());
    }
    public function testRejectsDuplicateOpenRequest(): void
    {
        $this->reserve(2);
        $this->expectException(InvalidReservation::class);
        $this->reserve(2);
    }
    public function testCrossSiteArrivalMovesCopyAndStartsThreeDayHold(): void
    {
        $row = $this->reserve(2, 5);
        self::assertSame(ReservationState::Transit, $row->getState());
        self::assertNull($row->getHoldUntil());
        (new ReceiveReservation($this->em))->receive($row->getId(), $this->day('2026-12-05'));
        self::assertSame(ReservationState::Ready, $row->getState());
        self::assertSame($this->items[5], $this->items[8]->getLibrary());
        self::assertSame('2026-12-07', $row->getHoldUntil()->format('Y-m-d'));
    }
    public function testTransitCopyCannotBeBorrowedBeforeArrival(): void
    {
        $this->reserve(2, 5);
        $this->expectException(InvalidReservation::class);
        $this->borrow(2);
    }
    public function testClosedRequestCannotBeCancelledAgain(): void
    {
        $row = $this->reserve();
        $service = new CancelReservation($this->em); $service->cancel($row->getId(), $this->day());
        $this->expectException(InvalidReservation::class); $service->cancel($row->getId(), $this->day());
    }
    public function testWaitingRequestCannotArrive(): void
    {
        $this->borrow(); $row = $this->reserve();
        $this->expectException(InvalidReservation::class);
        (new ReceiveReservation($this->em))->receive($row->getId(), $this->day());
    }
    public function testInactiveMemberIsRejected(): void
    {
        $this->expectException(InvalidReservation::class);
        (new ReserveEdition($this->em))->reserve($this->items[2]->getId(), $this->items[7]->getId(),
            $this->items[4]->getId(), $this->day('2027-01-01'));
    }

    public function testPrefersAvailableCopyAtPickupSite(): void
    {
        $local = new Copy($this->items[7], $this->items[5], 'Q-LOCAL');
        $this->em->persist($local); $this->em->flush();
        $row = $this->reserve(2, 5);
        self::assertSame(ReservationState::Ready, $row->getState());
        self::assertSame($local, $row->getCopy());
    }

    public function testReturnSkipsMemberWhoseMembershipExpired(): void
    {
        $loan = $this->borrow(); $first = $this->reserve(2); $next = $this->reserve(3);
        $this->items[3]->revise(new Member('Q3', 'Démo', $this->items[0], $this->day('2026-01-01'), $this->day('2027-12-31')));
        $this->em->flush();
        (new ReturnCopy($this->em))->returnLoan($loan->getId(), $this->day('2027-01-01'));
        self::assertSame(ReservationState::Cancelled, $first->getState());
        self::assertSame(ReservationState::Ready, $next->getState());
    }

    public function testRenewalRefusedWhenReaderWaits(): void
    {
        $loan = $this->borrow(); $this->reserve();
        $this->expectException(\App\Exception\InvalidLoan::class);
        (new \App\Service\RenewLoan($this->em))->renew($loan->getId(), $this->day());
    }

    public function testRenewalAllowedWithoutReservation(): void
    {
        $loan = $this->borrow();
        (new \App\Service\RenewLoan($this->em))->renew($loan->getId(), $this->day());
        self::assertSame('2026-12-31', $loan->getDueOn()->format('Y-m-d'));
    }
}
