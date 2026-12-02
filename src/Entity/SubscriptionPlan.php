<?php

declare(strict_types=1);

namespace App\Entity;

use App\Exception\InvalidMembership;
use Doctrine\ORM\Mapping as ORM;
use function Symfony\Component\String\u;

#[ORM\Entity]
class SubscriptionPlan
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\Column(length: 20, unique: true)] private string $code,
        #[ORM\Column(length: 120)] private string $name,
        #[ORM\Column(type: 'smallint')] private int $maxLoans,
        #[ORM\Column(type: 'smallint')] private int $loanDays,
    ) {
        $this->code = u($code)->replaceMatches('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '')->toString();
        $this->name = u($name)->replaceMatches('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '')->toString();
        $this->checkText();
        $this->checkLimits();
    }

    private function checkText(): void
    {
        if ($this->code === '' || mb_strlen($this->code, 'UTF-8') > 20) {
            throw new InvalidMembership('Plan code must contain 1 to 20 characters.');
        }
        if ($this->name === '' || mb_strlen($this->name, 'UTF-8') > 120) {
            throw new InvalidMembership('Plan name must contain 1 to 120 characters.');
        }
    }

    private function checkLimits(): void
    {
        if ($this->maxLoans < 1 || $this->maxLoans > 32767) {
            throw new InvalidMembership('Maximum loans must be between 1 and 32767.');
        }
        if ($this->loanDays < 1 || $this->loanDays > 32767) {
            throw new InvalidMembership('Loan days must be between 1 and 32767.');
        }
    }

    public function revise(self $values): void
    {
        $this->code = $values->code;
        $this->name = $values->name;
        $this->maxLoans = $values->maxLoans;
        $this->loanDays = $values->loanDays;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getMaxLoans(): int
    {
        return $this->maxLoans;
    }

    public function getLoanDays(): int
    {
        return $this->loanDays;
    }
}
