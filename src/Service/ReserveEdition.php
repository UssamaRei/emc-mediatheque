<?php
declare(strict_types=1);
namespace App\Service;
use App\Entity\{Member, Edition, Library, Reservation};
use App\Exception\InvalidReservation;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\{EntityManagerInterface, Query};
final readonly class ReserveEdition
{
    public function __construct(private EntityManagerInterface $em) {}
    public function reserve(int $member, int $edition, int $pickup, \DateTimeImmutable $day): Reservation
    {
        return $this->em->wrapInTransaction(fn () => $this->create($member, $edition, $pickup, $day));
    }
    private function create(int $memberId, int $editionId, int $pickupId, \DateTimeImmutable $day): Reservation
    {
        $member = $this->member($memberId);
        $edition = $this->em->find(Edition::class, $editionId);
        $pickup = $this->em->find(Library::class, $pickupId);
        if (!$edition || !$pickup) { throw new InvalidReservation('Edition or pickup site does not exist.'); }
        (new AllocateReservation($this->em))->allocate($edition, $day);
        $this->checkDuplicate($member, $edition);
        $row = new Reservation($member, $edition, $pickup, $day);
        $this->em->persist($row);
        $this->em->flush();
        (new AllocateReservation($this->em))->allocate($edition, $day);
        return $row;
    }
    private function member(int $id): Member
    {
        $member = $this->em->createQuery('SELECT m FROM App\Entity\Member m WHERE m.id = :id')->setParameter('id', $id)
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)->setHint(Query::HINT_REFRESH, true)->getOneOrNullResult();
        return $member ?? throw new InvalidReservation('Member does not exist.');
    }
    private function checkDuplicate(Member $member, Edition $edition): void
    {
        $rows = $this->em->createQuery('SELECT r FROM App\Entity\Reservation r WHERE r.member = :member AND r.activeEdition = :edition')
            ->setParameter('member', $member)->setParameter('edition', $edition)->setLockMode(LockMode::PESSIMISTIC_WRITE)->getResult();
        if ($rows !== []) { throw new InvalidReservation('Member already has an open reservation for this edition.'); }
    }
}
