<?php
declare(strict_types=1);
namespace App\Entity;
use App\Enum\{ReservationState, CopyCondition};
use App\Exception\InvalidReservation;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'uniq_member_active_edition', columns: ['member_id','active_edition_id'])]
class Reservation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;
    #[ORM\Column(type: 'string', length: 12, enumType: ReservationState::class)]
    private ReservationState $state = ReservationState::Waiting;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: true)]
    private ?Edition $activeEdition;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: true)]
    private ?Copy $copy = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: true, unique: true)]
    private ?Copy $heldCopy = null;
    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $holdUntil = null;
    public function __construct(
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] private Member $member,
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] private Edition $edition,
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] private Library $pickup,
        #[ORM\Column(type: 'date_immutable')] private \DateTimeImmutable $createdOn,
    ) {
        if (!$member->isActiveOn($createdOn)) { throw new InvalidReservation('Membership must be active to reserve.'); }
        $this->createdOn = $createdOn->setTime(0, 0);
        $this->activeEdition = $edition;
    }
    public function assign(Copy $copy, \DateTimeImmutable $day): void
    {
        if ((int)$day->format('Ymd') < (int)$this->createdOn->format('Ymd')) { throw new InvalidReservation('Allocation cannot precede the request.'); }
        if ($this->state !== ReservationState::Waiting || $copy->getEdition() !== $this->edition || $copy->getCondition() !== CopyCondition::Good) {
            throw new InvalidReservation('Only a waiting request can receive a good copy of its edition.');
        }
        $this->copy = $this->heldCopy = $copy;
        $this->state = ReservationState::Transit;
        if ($copy->getLibrary() === $this->pickup) { $this->arrive($day); }
    }
    public function arrive(\DateTimeImmutable $day): void
    {
        if ($this->state !== ReservationState::Transit || (int)$day->format('Ymd') < (int)$this->createdOn->format('Ymd')) {
            throw new InvalidReservation('Only an allocated transfer can arrive, on or after the request date.');
        }
        $limit = $day->setTime(0, 0)->modify('+2 days');
        if ((int)$limit->format('Y') > 9999) { throw new InvalidReservation('Hold date exceeds supported dates.'); }
        $this->copy->moveTo($this->pickup);
        $this->state = ReservationState::Ready;
        $this->holdUntil = $limit;
    }
    public function expire(\DateTimeImmutable $day): void
    {
        if ($this->state !== ReservationState::Ready || (int)$day->format('Ymd') <= (int)$this->holdUntil->format('Ymd')) {
            throw new InvalidReservation('A hold expires only after its last pickup day.');
        }
        $this->close(ReservationState::Expired);
    }
    public function cancel(): void
    {
        if (!in_array($this->state, [ReservationState::Waiting, ReservationState::Transit, ReservationState::Ready], true)) {
            throw new InvalidReservation('A closed reservation cannot be cancelled.');
        }
        $this->close(ReservationState::Cancelled);
    }
    public function collect(Member $member, Copy $copy, \DateTimeImmutable $day): void
    {
        if ($this->state !== ReservationState::Ready || $member !== $this->member || $copy !== $this->copy ||
            (int)$day->format('Ymd') < (int)$this->createdOn->format('Ymd') || (int)$day->format('Ymd') > (int)$this->holdUntil->format('Ymd')) {
            throw new InvalidReservation('This copy is not ready for this member on this day.');
        }
        $this->close(ReservationState::Collected);
    }
    private function close(ReservationState $state): void
    {
        $this->state = $state;
        $this->heldCopy = null;
        $this->activeEdition = null;
    }
    public function getId(): ?int { return $this->id; }
    public function getMember(): Member { return $this->member; }
    public function getEdition(): Edition { return $this->edition; }
    public function getPickup(): Library { return $this->pickup; }
    public function getCreatedOn(): \DateTimeImmutable { return $this->createdOn; }
    public function getState(): ReservationState { return $this->state; }
    public function getCopy(): ?Copy { return $this->copy; }
    public function getHoldUntil(): ?\DateTimeImmutable { return $this->holdUntil; }
}
