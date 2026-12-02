<?php
declare(strict_types=1);
namespace App\Service;
use App\Entity\Loan;
use App\Exception\InvalidLoan;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
final readonly class RenewLoan
{
    public function __construct(private EntityManagerInterface $em) {}
    public function renew(int $id, \DateTimeImmutable $day): void
    {
        $this->em->wrapInTransaction(fn () => $this->extend($id, $day));
    }
    private function extend(int $id, \DateTimeImmutable $day): void
    {
        $loan = $this->em->find(Loan::class, $id);
        if (!$loan) { throw new InvalidLoan('Loan does not exist.'); }
        $edition = $loan->getCopy()->getEdition();
        (new AllocateReservation($this->em))->allocate($edition, $day);
        $this->em->refresh($loan, LockMode::PESSIMISTIC_WRITE);
        $waiting = $this->em->createQuery('SELECT r FROM App\Entity\Reservation r WHERE r.activeEdition = :e')
            ->setParameter('e', $edition)->setLockMode(LockMode::PESSIMISTIC_WRITE)->getResult();
        if ($waiting !== []) { throw new InvalidLoan('Renewal refused: another reader has an open reservation.'); }
        $loan->renew($day);
    }
}
