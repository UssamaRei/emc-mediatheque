<?php
declare(strict_types=1);
namespace App\Service;
use App\Entity\Reservation;
use App\Exception\InvalidReservation;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
final readonly class CancelReservation
{
    public function __construct(private EntityManagerInterface $em) {}
    public function cancel(int $id, \DateTimeImmutable $day): void
    {
        $this->em->wrapInTransaction(fn () => $this->close($id, $day));
    }
    private function close(int $id, \DateTimeImmutable $day): void
    {
        $row = $this->em->find(Reservation::class, $id);
        if (!$row) { throw new InvalidReservation('Reservation does not exist.'); }
        $this->em->refresh($row->getEdition(), LockMode::PESSIMISTIC_WRITE);
        $this->em->refresh($row, LockMode::PESSIMISTIC_WRITE);
        $row->cancel();
        $this->em->flush();
        (new AllocateReservation($this->em))->allocate($row->getEdition(), $day);
    }
}
