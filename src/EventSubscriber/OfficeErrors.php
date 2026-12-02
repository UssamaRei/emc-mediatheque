<?php
declare(strict_types=1);
namespace App\EventSubscriber;
use Doctrine\DBAL\Exception\{UniqueConstraintViolationException, ForeignKeyConstraintViolationException};
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;
final readonly class OfficeErrors
{
    public function __construct(private Environment $twig) {}
    #[AsEventListener(event: 'kernel.exception')]
    public function show(ExceptionEvent $event): void
    {
        $error = $event->getThrowable();
        $message = match (true) {
            $error instanceof \DomainException => $error->getMessage(),
            $error instanceof UniqueConstraintViolationException => 'Cet identifiant existe déjà.',
            $error instanceof ForeignKeyConstraintViolationException => 'Ce document est encore référencé ; suppression refusée.',
            default => null,
        };
        if ($message !== null) { $event->setResponse(new Response($this->twig->render('office/error.html.twig', ['message'=>$message]), 422)); }
    }
}
