<?php
declare(strict_types=1);
namespace App\Controller;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
final class AuthController extends AbstractController
{
    #[Route('/login', name: 'login', methods: ['GET','POST'])]
    public function login(AuthenticationUtils $auth): Response
    {
        return $this->render('office/login.html.twig', ['last'=>$auth->getLastUsername(), 'error'=>$auth->getLastAuthenticationError()]);
    }
    #[Route('/logout', name: 'logout', methods: ['POST'])]
    public function logout(): Response { throw new \LogicException('Logout is handled by the firewall.'); }
}
