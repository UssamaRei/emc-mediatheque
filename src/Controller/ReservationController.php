<?php
declare(strict_types=1);
namespace App\Controller;
use App\Service\{ReservationScreen, ReserveEdition, CancelReservation, ReceiveReservation, AllocateReservation};
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Routing\Attribute\Route;
final class ReservationController extends AbstractController
{
    #[Route('/reservations', name: 'reservations', methods: ['GET'])]
    public function index(Request $r, ReservationScreen $screen): Response
    {
        return $this->render('office/reservations.html.twig', $screen->page(max(1, $r->query->getInt('page', 1))));
    }
    #[Route('/reservations', name: 'reserve_create', methods: ['POST'])]
    public function create(Request $r, ReserveEdition $reserve): Response
    {
        $this->check($r);
        $reserve->reserve($r->request->getInt('member'), $r->request->getInt('edition'), $r->request->getInt('pickup'), $this->today());
        return $this->redirectToRoute('reservations');
    }
    #[Route('/reservations/{id}/cancel', name: 'reserve_cancel', methods: ['POST'], requirements: ['id'=>'[0-9]+'])]
    public function cancel(int $id, Request $r, CancelReservation $cancel): Response
    {
        $this->check($r);
        $cancel->cancel($id, $this->today());
        return $this->redirectToRoute('reservations');
    }
    #[Route('/reservations/{id}/receive', name: 'reserve_receive', methods: ['POST'], requirements: ['id'=>'[0-9]+'])]
    public function receive(int $id, Request $r, ReceiveReservation $receive): Response
    {
        $this->check($r);
        $receive->receive($id, $this->today());
        return $this->redirectToRoute('reservations');
    }
    #[Route('/reservations/edition/{id}/refresh', name: 'reserve_refresh', methods: ['POST'], requirements: ['id'=>'[0-9]+'])]
    public function refresh(int $id, Request $r, AllocateReservation $queue): Response
    {
        $this->check($r);
        $queue->refresh($id, $this->today());
        return $this->redirectToRoute('reservations');
    }
    private function check(Request $r): void
    {
        if (!$this->isCsrfTokenValid('reservations', $r->request->getString('_token'))) { throw $this->createAccessDeniedException('Invalid CSRF token.'); }
    }
    private function today(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('today', new \DateTimeZone('Africa/Casablanca'));
    }
}
