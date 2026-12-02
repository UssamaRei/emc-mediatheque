<?php
declare(strict_types=1);
namespace App\Controller;
use App\Service\{RecordScreen, SaveRecord, DeleteRecord, BorrowCopy, ReturnCopy};
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Routing\Attribute\Route;
final class OfficeController extends AbstractController
{
    #[Route('/', name: 'home', methods: ['GET'])]
    public function home(): Response { return $this->redirectToRoute('catalogue'); }
    #[Route('/office/{type}', name: 'office', methods: ['GET'])]
    public function index(string $type, Request $r, RecordScreen $screen): Response
    {
        return $this->render('office/list.html.twig', $screen->page($type, max(1, $r->query->getInt('page', 1))));
    }
    #[Route('/office/{type}/edit/{id}', name: 'office_form', methods: ['GET'], requirements: ['id'=>'[0-9]+'])]
    public function form(string $type, int $id, RecordScreen $screen): Response
    {
        return $this->render('office/form.html.twig', $screen->form($type, $id));
    }
    #[Route('/office/{type}/save/{id}', name: 'office_save', methods: ['POST'], requirements: ['id'=>'[0-9]+'])]
    public function save(string $type, int $id, Request $r, SaveRecord $save): Response
    {
        if (in_array($type, ['plans','libraries'], true)) { $this->denyAccessUnlessGranted('ROLE_ADMIN'); }
        $this->denyAccessUnlessGrantedToken($r, $type);
        $save->save($type, $id, $r->request->all());
        return $this->redirectToRoute('office', ['type'=>$type]);
    }
    #[Route('/office/{type}/delete/{id}', name: 'office_delete', methods: ['POST'], requirements: ['id'=>'[0-9]+'])]
    public function delete(string $type, int $id, Request $r, DeleteRecord $delete): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->denyAccessUnlessGrantedToken($r, $type);
        $delete->delete($type, $id);
        return $this->redirectToRoute('office', ['type'=>$type]);
    }
    #[Route('/borrow', name: 'borrow', methods: ['POST'])]
    public function borrow(Request $r, BorrowCopy $borrow): Response
    {
        $this->denyAccessUnlessGrantedToken($r, 'loans');
        $borrow->borrow($r->request->getInt('member'), $r->request->getInt('copy'), new \DateTimeImmutable('today', new \DateTimeZone('Africa/Casablanca')));
        return $this->redirectToRoute('office', ['type'=>'loans']);
    }
    #[Route('/return/{id}', name: 'return', methods: ['POST'], requirements: ['id'=>'[0-9]+'])]
    public function returnLoan(int $id, Request $r, ReturnCopy $return): Response
    {
        $this->denyAccessUnlessGrantedToken($r, 'loans');
        $return->returnLoan($id, new \DateTimeImmutable('today', new \DateTimeZone('Africa/Casablanca')));
        return $this->redirectToRoute('office', ['type'=>'loans']);
    }
    private function denyAccessUnlessGrantedToken(Request $r, string $type): void
    {
        if (!$this->isCsrfTokenValid($type, $r->request->getString('_token'))) { throw $this->createAccessDeniedException('Invalid CSRF token.'); }
    }
}
