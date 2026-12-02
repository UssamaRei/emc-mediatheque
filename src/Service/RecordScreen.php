<?php
declare(strict_types=1);
namespace App\Service;
use App\Entity\{Library, Work, Edition, Copy, Contributor, Contribution, SubscriptionPlan, Member, Loan};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
final readonly class RecordScreen
{
    public const TYPES = ['libraries'=>Library::class, 'works'=>Work::class, 'editions'=>Edition::class,
        'copies'=>Copy::class, 'contributors'=>Contributor::class, 'contributions'=>Contribution::class,
        'plans'=>SubscriptionPlan::class, 'members'=>Member::class, 'loans'=>Loan::class];
    public function __construct(private EntityManagerInterface $em) {}
    public function entity(string $type): string
    {
        return self::TYPES[$type] ?? throw new NotFoundHttpException();
    }
    public function page(string $type, int $page): array
    {
        $class = $this->entity($type);
        return ['type'=>$type, 'types'=>array_keys(self::TYPES), 'fields'=>$this->fields($class),
            'rows'=>$this->em->getRepository($class)->findBy([], ['id'=>'ASC'], 30, ($page-1)*30),
            'page'=>$page, 'total'=>$this->em->getRepository($class)->count([]),
            'members'=>$type === 'loans' ? $this->em->getRepository(Member::class)->findAll() : [],
            'copies'=>$type === 'loans' ? $this->em->getRepository(Copy::class)->findAll() : []];
    }
    public function fields(string $class): array
    {
        $fields = array_map(fn ($p) => $p->getName(), (new \ReflectionClass($class))->getConstructor()->getParameters());
        return $class === Loan::class ? [...$fields, 'dueOn', 'returnedOn'] : $fields;
    }
    public function form(string $type, int $id): array
    {
        $class = $this->entity($type);
        if ($type === 'loans') { throw new NotFoundHttpException(); }
        $item = $id ? $this->em->find($class, $id) : null;
        if ($id && !$item) { throw new NotFoundHttpException(); }
        return ['type'=>$type, 'types'=>array_keys(self::TYPES), 'id'=>$id, 'item'=>$item, 'inputs'=>$this->inputs($class)];
    }
    private function inputs(string $class): array
    {
        $inputs = [];
        foreach ((new \ReflectionClass($class))->getConstructor()->getParameters() as $p) {
            $name = $p->getType()->getName();
            $choices = is_subclass_of($name, \BackedEnum::class) ? $name::cases() : [];
            if (str_starts_with($name, 'App\\Entity\\')) {
                $choices = $this->em->getRepository($name)->findBy([], ['id'=>'ASC']);
            }
            $inputs[] = ['name'=>$p->getName(), 'kind'=>$name, 'required'=>!$p->allowsNull(), 'choices'=>$choices];
        }
        return $inputs;
    }
}
