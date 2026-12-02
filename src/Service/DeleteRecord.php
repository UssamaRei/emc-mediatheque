<?php
declare(strict_types=1);
namespace App\Service;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
final readonly class DeleteRecord
{
    public function __construct(private EntityManagerInterface $em, private RecordScreen $screen) {}
    public function delete(string $type, int $id): void
    {
        if ($type === 'loans') { throw new NotFoundHttpException(); }
        $item = $this->em->find($this->screen->entity($type), $id);
        if (!$item) { throw new NotFoundHttpException(); }
        $this->em->remove($item);
        $this->em->flush();
    }
}
