<?php
declare(strict_types=1);
namespace App\Service;
use App\Entity\{Member, Loan, Reservation, Edition, Library};
use Doctrine\ORM\EntityManagerInterface;
final readonly class MemberScreen
{
    public function __construct(private EntityManagerInterface $em) {}
    public function page(Member $member): array
    {
        return ['member'=>$member,'loans'=>$this->em->getRepository(Loan::class)->findBy(['member'=>$member], ['id'=>'DESC']),
            'reservations'=>$this->em->getRepository(Reservation::class)->findBy(['member'=>$member], ['id'=>'DESC']),
            'editions'=>$this->em->getRepository(Edition::class)->findAll(),'sites'=>$this->em->getRepository(Library::class)->findAll()];
    }
}
