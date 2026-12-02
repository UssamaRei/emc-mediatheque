<?php
declare(strict_types=1);
namespace App\Service;
use Doctrine\ORM\EntityManagerInterface;
final readonly class Dashboard
{
    public function __construct(private EntityManagerInterface $em) {}
    public function read(): array
    {
        $db = $this->em->getConnection();
        $copies = (int)$db->fetchOne('SELECT COUNT(*) FROM copy');
        $loans = (int)$db->fetchOne('SELECT COUNT(*) FROM loan');
        $rank = 'SELECT w.id, w.title, COUNT(l.id) AS uses FROM work w LEFT JOIN edition e ON e.work_id=w.id LEFT JOIN copy c ON c.edition_id=e.id LEFT JOIN loan l ON l.copy_id=c.id GROUP BY w.id,w.title';
        return ['copies'=>$copies,'loans'=>$loans,'rotation'=>$copies ? $loans/$copies : 0,
            'top'=>$db->fetchAllAssociative($rank.' ORDER BY uses DESC,w.id ASC LIMIT 10'),
            'never'=>$db->fetchAllAssociative($rank.' HAVING COUNT(l.id)=0 ORDER BY w.title LIMIT 30'),
            'members'=>(int)$db->fetchOne('SELECT COUNT(*) FROM library_member'),
            'active'=>(int)$db->fetchOne('SELECT COUNT(*) FROM loan WHERE returned_on IS NULL')];
    }
}
