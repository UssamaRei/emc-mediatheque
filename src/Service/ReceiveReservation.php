<?php
declare(strict_types=1);
namespace App\Service;
use App\Entity\Reservation;
use App\Exception\InvalidReservation;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
final readonly class ReceiveReservation
{
    public function __construct(private EntityManagerInterface $em) {}
    public function receive(int $id, \DateTimeImmutable $day): void
    {
        $this->em->wrapInTransaction(fn () => $this->arrive($id, $day));
    }
    private function arrive(int $id, \DateTimeImmutable $day): void
    {
        $row = $this->em->find(Reservation::class, $id);
        if (!$row) { throw new InvalidReservation('Reservation does not exist.'); }
        (new AllocateReservation($this->em))->allocate($row->getEdition(), $day);
        $this->em->refresh($row, LockMode::PESSIMISTIC_WRITE);
        $row->arrive($day);
    }
}
