<?php
declare(strict_types=1);
namespace App\Service;
use App\Entity\{Work, Edition, Loan, Contribution};
use Doctrine\ORM\EntityManagerInterface;
final readonly class PublicCatalogue
{
    public function __construct(private EntityManagerInterface $em) {}
    public function search(string $term, int $page): array
    {
        $query = $this->em->getRepository(Work::class)->createQueryBuilder('w');
        if ($term !== '') { $query->where('LOWER(w.title) LIKE LOWER(:term)')->setParameter('term', '%'.mb_substr($term,0,100).'%'); }
        $total = (int)(clone $query)->select('COUNT(w.id)')->getQuery()->getSingleScalarResult();
        $rows = $query->orderBy('w.title','ASC')->setFirstResult(($page-1)*24)->setMaxResults(24)->getQuery()->getResult();
        return ['rows'=>$rows,'q'=>$term,'page'=>$page,'total'=>$total];
    }
    public function details(int $id): array
    {
        $work = $this->em->find(Work::class, $id) ?? throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
        $editions=$this->em->getRepository(Edition::class)->findBy(['work'=>$work]);
        return ['work'=>$work,'editions'=>$editions,'copies'=>$this->copies($id),
            'credits'=>$this->em->getRepository(Contribution::class)->findBy(['edition'=>$editions])];
    }
    private function copies(int $work): array
    {
        return $this->em->getConnection()->fetchAllAssociative('SELECT c.id,c.inventory_code,c.physical_condition,s.name AS site,
            NOT EXISTS(SELECT l.id FROM loan l WHERE l.copy_id=c.id AND l.returned_on IS NULL)
            AND NOT EXISTS(SELECT r.id FROM reservation r WHERE r.held_copy_id=c.id) AS available
            FROM copy c JOIN edition e ON e.id=c.edition_id JOIN library s ON s.id=c.library_id WHERE e.work_id=?', [$work]);
    }
}
