<?php
declare(strict_types=1);
namespace App\Service;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Loan;
use App\Exception\InvalidRecord;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
final readonly class SaveRecord
{
    public function __construct(private EntityManagerInterface $em, private RecordScreen $screen) {}
    public function save(string $type, int $id, array $data): void
    {
        $class = $this->screen->entity($type);
        if ($class === Loan::class) { throw new NotFoundHttpException(); }
        $args = array_map(fn ($p) => $this->value($p, $data[$p->getName()] ?? ''), (new \ReflectionClass($class))->getConstructor()->getParameters());
        $candidate = new $class(...$args);
        $item = $id ? $this->em->find($class, $id) : $candidate;
        if (!$item) { throw new NotFoundHttpException(); }
        if ($id) { $item->revise($candidate); }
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
}
