<?php
declare(strict_types=1);
namespace App\Controller;
use App\Service\Dashboard;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
final class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'dashboard', methods: ['GET'])]
    public function index(Dashboard $dashboard): Response
    {
        return $this->render('office/dashboard.html.twig', $dashboard->read());
    }
}
