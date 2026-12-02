<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\CopyCondition;
use App\Exception\InvalidLoan;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Loan
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    // A nullable unique reference releases the copy while keeping its loan history.
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: true, unique: true)]
    private ?Copy $activeCopy;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $dueOn;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $returnedOn = null;

    public function __construct(
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] private Member $member,
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] private Copy $copy,
        #[ORM\Column(type: 'date_immutable')] private \DateTimeImmutable $startedOn,
    ) {
        $this->startedOn = $startedOn->setTime(0, 0);
        $this->checkBorrowing();
        $due = $this->startedOn->modify('+'.$member->getPlan()->getLoanDays().' days');
        $this->dueOn = (int) $due->format('Ymd') > (int) $member->getExpiresOn()->format('Ymd') ? $member->getExpiresOn() : $due;
        $this->activeCopy = $copy;
    }

    private function checkBorrowing(): void
    {
        if (!$this->member->isActiveOn($this->startedOn)) {
            throw new InvalidLoan('Membership is not active on the borrowing date.');
        }
        if ($this->copy->getCondition() !== CopyCondition::Good) {
            throw new InvalidLoan('Only copies in good condition can be borrowed.');
        }
    }

    public function returnOn(\DateTimeImmutable $day): void
    {
        $date = (int) $day->format('Ymd');
        if ($this->returnedOn !== null || $date < (int) $this->startedOn->format('Ymd') || $date > 99991231) {
            throw new InvalidLoan('Return must occur once, on or after borrowing, within supported dates.');
        }
        $this->returnedOn = $day->setTime(0, 0);
        $this->activeCopy = null;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMember(): Member
    {
        return $this->member;
    }

    public function getCopy(): Copy
    {
        return $this->copy;
    }

    public function getStartedOn(): \DateTimeImmutable
    {
        return $this->startedOn;
    }

    public function getDueOn(): \DateTimeImmutable
    {
        return $this->dueOn;
    }

    public function getReturnedOn(): ?\DateTimeImmutable
    {
        return $this->returnedOn;
    }
}
