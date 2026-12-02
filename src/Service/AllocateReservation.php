<?php
declare(strict_types=1);
namespace App\Service;
use App\Entity\{Edition, Reservation};
use App\Enum\ReservationState;
use App\Exception\InvalidReservation;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\{EntityManagerInterface, Query};
final readonly class AllocateReservation
{
    public function __construct(private EntityManagerInterface $em) {}
    public function refresh(int $id, \DateTimeImmutable $day): void
    {
        $this->em->wrapInTransaction(function () use ($id, $day) {
            $edition = $this->em->find(Edition::class, $id);
            if (!$edition) { throw new InvalidReservation('Edition does not exist.'); }
            $this->allocate($edition, $day);
        });
    }
    public function allocate(Edition $edition, \DateTimeImmutable $day): void
    {
        $this->em->refresh($edition, LockMode::PESSIMISTIC_WRITE);
        $rows = $this->rows($edition);
        $this->release($rows, $day);
        $this->em->flush();
        $copies = $this->freeCopies($edition);
        foreach ($rows as $row) {
            if ($row->getState() === ReservationState::Waiting && $copies !== []) { $row->assign($this->choose($copies, $row->getPickup()), $day); }
        }
        $this->em->flush();
    }
    private function rows(Edition $edition): array
    {
        return $this->em->createQuery('SELECT r FROM App\Entity\Reservation r WHERE r.activeEdition = :edition ORDER BY r.id ASC')
            ->setParameter('edition', $edition)->setLockMode(LockMode::PESSIMISTIC_WRITE)->setHint(Query::HINT_REFRESH, true)->getResult();
    }
    private function release(array $rows, \DateTimeImmutable $day): void
    {
        foreach ($rows as $row) {
            if ($row->getState() === ReservationState::Ready && (int)$row->getHoldUntil()->format('Ymd') < (int)$day->format('Ymd')) {
                $row->expire($day);
            } elseif (!$row->getMember()->isActiveOn($day)) { $row->cancel(); }
        }
    }
    private function freeCopies(Edition $edition): array
    {
        $dql = 'SELECT c FROM App\Entity\Copy c WHERE c.edition = :edition AND c.physicalCondition = :good
            AND NOT EXISTS (SELECT l.id FROM App\Entity\Loan l WHERE l.copy = c AND l.returnedOn IS NULL)
            AND NOT EXISTS (SELECT r.id FROM App\Entity\Reservation r WHERE r.heldCopy = c) ORDER BY c.id ASC';
        return $this->em->createQuery($dql)->setParameter('edition', $edition)->setParameter('good', 'good')
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)->setHint(Query::HINT_REFRESH, true)->getResult();
    }
    private function choose(array &$copies, \App\Entity\Library $pickup): \App\Entity\Copy
    {
        foreach ($copies as $index => $copy) {
            if ($copy->getLibrary() === $pickup) { return array_splice($copies, $index, 1)[0]; }
        }
        return array_shift($copies);
    }
}
