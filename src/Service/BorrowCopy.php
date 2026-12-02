<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\{Copy, Loan, Member};
use App\Exception\InvalidLoan;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\{EntityManagerInterface, Query};

final readonly class BorrowCopy
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function borrow(int $memberId, int $copyId, \DateTimeImmutable $day): Loan
    {
        return $this->em->wrapInTransaction(fn () => $this->create($memberId, $copyId, $day));
    }

    private function create(int $memberId, int $copyId, \DateTimeImmutable $day): Loan
    {
        $member = $this->locked(Member::class, $memberId);
        $copy = $this->locked(Copy::class, $copyId);
        if ($this->activeCount('member', $member) >= $member->getPlan()->getMaxLoans()) {
            throw new InvalidLoan('Member has reached the simultaneous loan limit.');
        }
        if ($this->activeCount('copy', $copy) > 0) {
            throw new InvalidLoan('Copy is already on loan.');
        }
        $loan = new Loan($member, $copy, $day);
        $this->em->persist($loan);
        return $loan;
    }

    private function locked(string $class, int $id): object
    {
        $item = $this->em->createQuery('SELECT x FROM '.$class.' x WHERE x.id = :id')
            ->setParameter('id', $id)->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->setHint(Query::HINT_REFRESH, true)->getOneOrNullResult();
        if ($item === null) {
            throw new InvalidLoan('Member or copy does not exist.');
        }
        return $item;
    }

    private function activeCount(string $field, object $item): int
    {
        return count($this->em->createQuery('SELECT l FROM App\Entity\Loan l WHERE l.'.$field.' = :item AND l.returnedOn IS NULL')
            ->setParameter('item', $item)->setLockMode(LockMode::PESSIMISTIC_WRITE)->getResult());
    }
}
