<?php
declare(strict_types=1);
namespace App\Service;
use App\Entity\{Reservation, Edition, Member, Library};
use Doctrine\ORM\EntityManagerInterface;
final readonly class ReservationScreen
{
    public function __construct(private EntityManagerInterface $em) {}
    public function page(int $page): array
    {
        return ['rows'=>$this->em->getRepository(Reservation::class)->findBy([], ['id'=>'ASC'], 30, ($page-1)*30),
            'total'=>$this->em->getRepository(Reservation::class)->count([]), 'page'=>$page,
            'members'=>$this->em->getRepository(Member::class)->findAll(),
            'editions'=>$this->em->getRepository(Edition::class)->findAll(),
            'sites'=>$this->em->getRepository(Library::class)->findAll()];
    }
}
