<?php

declare(strict_types=1);

namespace App\Command;

use App\Exception\InvalidDemo;
use App\Service\LoadDemo;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface, InputOption};
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:demo', description: 'Load fictional demonstration data into an empty database.')]
final class DemoCommand extends Command
{
    public function __construct(private readonly LoadDemo $loader)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('date', null, InputOption::VALUE_REQUIRED, 'Reference day (YYYY-MM-DD); defaults to today in Morocco.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $day = $this->day($input->getOption('date'));
        $counts = $this->loader->load($day);
        $io = new SymfonyStyle($input, $output);
        $io->success('Demo loaded for '.$day->format('Y-m-d').'. All people and publications are fictional.');
        $io->table(['Record', 'Count'], array_map(fn ($key, $count) => [$key, $count], array_keys($counts), $counts));
        return Command::SUCCESS;
    }

    private function day(?string $value): \DateTimeImmutable
    {
        $zone = new \DateTimeZone('Africa/Casablanca');
        $value ??= (new \DateTimeImmutable('today', $zone))->format('Y-m-d');
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, $zone);
        if ($day === false || $day->format('Y-m-d') !== $value) {
            throw new InvalidDemo('Date must be a valid YYYY-MM-DD calendar date.');
        }
        return $day;
    }
}
