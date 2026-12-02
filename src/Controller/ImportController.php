<?php
declare(strict_types=1);
namespace App\Controller;
use App\Service\ImportBooks;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Routing\Attribute\Route;
final class ImportController extends AbstractController
{
    #[Route('/import',name:'import_books',methods:['GET'])]
    public function index(): Response {return $this->render('office/import.html.twig',['reports'=>[]]);}
    #[Route('/import',name:'import_execute',methods:['POST'])]
    public function execute(Request $r,ImportBooks $books): Response
    {
        if(!$this->isCsrfTokenValid('import',$r->request->getString('_token'))){throw $this->createAccessDeniedException();}
        return $this->render('office/import.html.twig',['reports'=>$books->import($r->request->getString('isbns'))]);
    }
}
