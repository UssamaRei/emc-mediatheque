<?php
declare(strict_types=1);
namespace App\Service;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\{Loan,Copy,Reservation};
use Doctrine\DBAL\LockMode;
use App\Exception\InvalidRecord;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
final readonly class SaveRecord
{
    public function __construct(private EntityManagerInterface $em, private RecordScreen $screen) {}
    public function save(string $type, int $id, array $data): void
    {
        $this->em->wrapInTransaction(fn () => $this->apply($type, $id, $data));
    }
    private function apply(string $type, int $id, array $data): void
    {
        $class = $this->screen->entity($type);
        if ($class === Loan::class) { throw new NotFoundHttpException(); }
        $args = array_map(fn ($p) => $this->value($p, $data[$p->getName()] ?? ''), (new \ReflectionClass($class))->getConstructor()->getParameters());
        $candidate = new $class(...$args);
        $item = $id ? $this->em->find($class, $id) : $candidate;
        if (!$item) { throw new NotFoundHttpException(); }
        if ($id) { $this->checkCopy($item); $item->revise($candidate); }
        $this->em->persist($item);
        $this->em->flush();
    }
    private function value(\ReflectionParameter $p, mixed $input): mixed
    {
        if (!is_string($input)) { throw new InvalidRecord('Invalid field value.'); }
        if ($input === '' && $p->allowsNull()) { return null; }
        $type = $p->getType()->getName();
        return match (true) {
            $type === 'int' => filter_var($input, FILTER_VALIDATE_INT) !== false ? (int)$input : throw new InvalidRecord('An integer is required.'),
            $type === \DateTimeImmutable::class => $this->date($input),
            is_subclass_of($type, \BackedEnum::class) => $type::tryFrom($input) ?? throw new InvalidRecord('Invalid selection.'),
            str_starts_with($type, 'App\\Entity\\') => $this->em->find($type, ctype_digit($input) ? (int)$input : 0) ?? throw new InvalidRecord('Related record is missing.'),
            default => $input,
        };
    }
    private function date(string $value): \DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone('Africa/Casablanca'));
        if (!$date || $date->format('Y-m-d') !== $value) { throw new InvalidRecord('Invalid calendar date.'); }
        return $date;
    }
    private function checkCopy(object $item): void
    {
        if (!$item instanceof Copy) { return; }
        $this->em->refresh($item->getEdition(),LockMode::PESSIMISTIC_WRITE);
        $this->em->refresh($item,LockMode::PESSIMISTIC_WRITE);
        $loans=$this->em->createQuery('SELECT l FROM App\Entity\Loan l WHERE l.copy = :c AND l.returnedOn IS NULL')
            ->setParameter('c',$item)->setLockMode(LockMode::PESSIMISTIC_WRITE)->getResult();
        $holds=$this->em->createQuery('SELECT r FROM App\Entity\Reservation r WHERE r.heldCopy = :c')
            ->setParameter('c',$item)->setLockMode(LockMode::PESSIMISTIC_WRITE)->getResult();
        if ($loans!==[] || $holds!==[]) { throw new InvalidRecord('A loaned or held copy must be handled through circulation, not catalogue editing.'); }
    }
}
