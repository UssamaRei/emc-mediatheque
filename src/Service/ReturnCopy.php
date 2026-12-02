<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Loan;
use App\Exception\InvalidLoan;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\{EntityManagerInterface, Query};

final readonly class ReturnCopy
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function returnLoan(int $id, \DateTimeImmutable $day): void
    {
        $this->em->wrapInTransaction(fn () => $this->close($id, $day));
    }

    private function close(int $id, \DateTimeImmutable $day): void
    {
        $loan = $this->lockedLoan($id);
        $loan->returnOn($day);
        $this->em->flush();
        (new AllocateReservation($this->em))->allocate($loan->getCopy()->getEdition(), $day);
    }

    private function lockedLoan(int $id): Loan
    {
        $existing = $this->em->find(Loan::class, $id);
        if (!$existing) { throw new InvalidLoan('Loan does not exist.'); }
        $this->em->refresh($existing->getCopy()->getEdition(), LockMode::PESSIMISTIC_WRITE);
        $loan = $this->em->createQuery('SELECT l FROM App\Entity\Loan l WHERE l.id = :id')
            ->setParameter('id', $id)->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->setHint(Query::HINT_REFRESH, true)->getOneOrNullResult();
        if ($loan === null) {
            throw new InvalidLoan('Loan does not exist.');
        }
        return $loan;
    }
}
