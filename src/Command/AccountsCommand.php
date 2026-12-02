<?php
declare(strict_types=1);
namespace App\Command;
use App\Entity\{Account, Member};
use App\Enum\AccountRole;
use App\Exception\InvalidRecord;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name: 'app:accounts', description: 'Create missing demo accounts using DEMO_PASSWORD from the environment.')]
final class AccountsCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $em) { parent::__construct(); }
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $password = $_SERVER['DEMO_PASSWORD'] ?? getenv('DEMO_PASSWORD');
        if (!is_string($password) || strlen($password) < 12) { throw new InvalidRecord('Set DEMO_PASSWORD to at least 12 characters.'); }
        foreach (AccountRole::cases() as $role) { $this->create($role, $password); }
        $this->em->flush();
        $output->writeln('Missing accounts created: admin, librarian, member. Existing accounts were preserved.');
        return Command::SUCCESS;
    }
    private function create(AccountRole $role, string $password): void
    {
        if ($this->em->getRepository(Account::class)->findOneBy(['login'=>$role->value])) { return; }
        $member = $role === AccountRole::Member ? $this->em->getRepository(Member::class)->findOneBy(['number'=>'DEMO-021']) : null;
        $this->em->persist(new Account($role->value, password_hash($password, PASSWORD_DEFAULT), $role, $member));
    }
}
