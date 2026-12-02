<?php
declare(strict_types=1);
namespace App\Service;
use App\Entity\Loan;
use App\Enum\CopyCondition;
use App\Exception\InvalidLoan;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
final readonly class ReportCopy
{
    public function __construct(private EntityManagerInterface $em) {}
    public function report(int $id, string $condition, \DateTimeImmutable $day): void
    {
        $this->em->wrapInTransaction(fn () => $this->apply($id, $condition, $day));
    }
    private function apply(int $id, string $value, \DateTimeImmutable $day): void
    {
        $condition = CopyCondition::tryFrom($value) ?? throw new InvalidLoan('Invalid copy condition.');
        $loan = $this->em->find(Loan::class, $id);
        if (!$loan) { throw new InvalidLoan('Loan does not exist.'); }
        $this->em->refresh($loan->getCopy()->getEdition(), LockMode::PESSIMISTIC_WRITE);
        $this->em->refresh($loan, LockMode::PESSIMISTIC_WRITE);
        $loan->report($condition, $day);
        $this->em->flush();
        (new AllocateReservation($this->em))->allocate($loan->getCopy()->getEdition(), $day);
    }
}
