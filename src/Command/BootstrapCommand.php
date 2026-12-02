<?php
declare(strict_types=1);
namespace App\Command;
use App\Entity\Work;
use App\Service\LoadDemo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name: 'app:bootstrap', description: 'Load demo only when the catalogue is empty.')]
final class BootstrapCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly LoadDemo $loader) { parent::__construct(); }
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($this->em->getRepository(Work::class)->count([]) === 0) {
            $this->loader->load(new \DateTimeImmutable('today',new \DateTimeZone('Africa/Casablanca')));
        }
        $output->writeln('Catalogue ready. Existing catalogue preserved.');
        return Command::SUCCESS;
    }
}
