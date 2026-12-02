<?php

declare(strict_types=1);

namespace App\Entity;

use App\Exception\InvalidMembership;
use Doctrine\ORM\Mapping as ORM;
use function Symfony\Component\String\u;

#[ORM\Entity]
#[ORM\Table(name: 'library_member')]
class Member
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\Column(length: 40, unique: true)] private string $number,
        #[ORM\Column(length: 160)] private string $name,
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] private SubscriptionPlan $plan,
        #[ORM\Column(type: 'date_immutable')] private \DateTimeImmutable $startsOn,
        #[ORM\Column(type: 'date_immutable')] private \DateTimeImmutable $expiresOn,
    ) {
        $this->number = u($number)->replaceMatches('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '')->toString();
        $this->name = u($name)->replaceMatches('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '')->toString();
        $this->startsOn = $startsOn->setTime(0, 0);
        $this->expiresOn = $expiresOn->setTime(0, 0);
        $this->checkText();
        $this->checkPeriod();
    }

    private function checkText(): void
    {
        if ($this->number === '' || mb_strlen($this->number, 'UTF-8') > 40) {
            throw new InvalidMembership('Member number must contain 1 to 40 characters.');
        }
        if ($this->name === '' || mb_strlen($this->name, 'UTF-8') > 160) {
            throw new InvalidMembership('Member name must contain 1 to 160 characters.');
        }
    }

    private function checkPeriod(): void
    {
        $startYear = (int) $this->startsOn->format('Y');
        $endYear = (int) $this->expiresOn->format('Y');
        $outsideRange = min($startYear, $endYear) < 1000 || max($startYear, $endYear) > 9999;
        if ($outsideRange || $this->startsOn->format('Y-m-d') > $this->expiresOn->format('Y-m-d')) {
            throw new InvalidMembership('Membership dates must be within 1000–9999 and end on or after start.');
        }
    }

    public function isActiveOn(\DateTimeImmutable $day): bool
    {
        $date = (int) $day->format('Ymd');

        return $date >= (int) $this->startsOn->format('Ymd') && $date <= (int) $this->expiresOn->format('Ymd');
    }

    public function revise(self $values): void
    {
        $this->number = $values->number;
        $this->name = $values->name;
        $this->plan = $values->plan;
        $this->startsOn = $values->startsOn;
        $this->expiresOn = $values->expiresOn;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumber(): string
    {
        return $this->number;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getPlan(): SubscriptionPlan
    {
        return $this->plan;
    }

    public function getStartsOn(): \DateTimeImmutable
    {
        return $this->startsOn;
    }

    public function getExpiresOn(): \DateTimeImmutable
    {
        return $this->expiresOn;
    }
}
