<?php
declare(strict_types=1);
namespace App\Controller;
use App\Service\{MemberScreen, ReserveEdition, CancelReservation, RenewLoan};
use App\Entity\{Reservation, Loan};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Routing\Attribute\Route;
final class MemberController extends AbstractController
{
    #[Route('/member', name: 'member_area', methods: ['GET'])]
    public function index(MemberScreen $screen): Response
    {
        return $this->render('office/member.html.twig', $screen->page($this->getUser()->getMember()));
    }
    #[Route('/member/reserve', name: 'member_reserve', methods: ['POST'])]
    public function reserve(Request $r, ReserveEdition $service): Response
    {
        $this->check($r);
        $service->reserve($this->getUser()->getMember()->getId(), $r->request->getInt('edition'), $r->request->getInt('pickup'), $this->day());
        return $this->redirectToRoute('member_area');
    }
    #[Route('/member/cancel/{id}', name: 'member_cancel', methods: ['POST'])]
    public function cancel(int $id, Request $r, EntityManagerInterface $em, CancelReservation $service): Response
    {
        $this->check($r);
        $this->owns($em->find(Reservation::class,$id));
        $service->cancel($id,$this->day());
        return $this->redirectToRoute('member_area');
    }
    #[Route('/member/renew/{id}', name: 'member_renew', methods: ['POST'])]
    public function renew(int $id, Request $r, EntityManagerInterface $em, RenewLoan $service): Response
    {
        $this->check($r);
        $this->owns($em->find(Loan::class,$id));
        $service->renew($id,$this->day());
        return $this->redirectToRoute('member_area');
    }
    private function owns(?object $row): void
    {
        if (!$row || $row->getMember()->getId() !== $this->getUser()->getMember()->getId()) { throw $this->createAccessDeniedException(); }
    }
    private function check(Request $r): void
    {
        if (!$this->isCsrfTokenValid('member', $r->request->getString('_token'))) { throw $this->createAccessDeniedException(); }
    }
    private function day(): \DateTimeImmutable { return new \DateTimeImmutable('today',new \DateTimeZone('Africa/Casablanca')); }
}
