<?php
declare(strict_types=1);
namespace App\Controller;
use App\Service\{RenewLoan, ReportCopy};
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Routing\Attribute\Route;
final class LoanActionsController extends AbstractController
{
    #[Route('/loan/{id}/renew', name: 'loan_renew', methods: ['POST'])]
    public function renew(int $id, Request $r, RenewLoan $service): Response
    {
        $this->check($r);
        $service->renew($id, $this->day());
        return $this->redirectToRoute('office', ['type'=>'loans']);
    }
    #[Route('/loan/{id}/report', name: 'loan_report', methods: ['POST'])]
    public function report(int $id, Request $r, ReportCopy $service): Response
    {
        $this->check($r);
        $service->report($id, $r->request->getString('condition'), $this->day());
        return $this->redirectToRoute('office', ['type'=>'loans']);
    }
    private function check(Request $r): void
    {
        if (!$this->isCsrfTokenValid('loans', $r->request->getString('_token'))) { throw $this->createAccessDeniedException(); }
    }
    private function day(): \DateTimeImmutable { return new \DateTimeImmutable('today', new \DateTimeZone('Africa/Casablanca')); }
}
