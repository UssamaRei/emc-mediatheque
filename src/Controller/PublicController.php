<?php
declare(strict_types=1);
namespace App\Controller;
use App\Service\PublicCatalogue;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Routing\Attribute\Route;
final class PublicController extends AbstractController
{
    #[Route('/catalogue', name: 'catalogue', methods: ['GET'])]
    public function index(Request $r, PublicCatalogue $catalogue): Response
    {
        return $this->render('office/catalogue.html.twig', $catalogue->search(trim($r->query->getString('q')), max(1,$r->query->getInt('page',1))));
    }
    #[Route('/catalogue/{id}', name: 'catalogue_details', methods: ['GET'], requirements: ['id'=>'[0-9]+'])]
    public function details(int $id, PublicCatalogue $catalogue): Response
    {
        return $this->render('office/details.html.twig', $catalogue->details($id));
    }
}
