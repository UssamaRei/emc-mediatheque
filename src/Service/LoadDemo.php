<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\{Contribution, Contributor, Copy, Edition, Library, Loan, Member, SubscriptionPlan, Work, Reservation, Account};
use App\Enum\{ContributorRole, CopyCondition, MediaKind};
use App\Exception\InvalidDemo;
use Doctrine\ORM\EntityManagerInterface;

final readonly class LoadDemo
{
    private const TABLES = ['libraries' => Library::class, 'plans' => SubscriptionPlan::class,
        'members' => Member::class, 'works' => Work::class, 'editions' => Edition::class,
        'copies' => Copy::class, 'contributors' => Contributor::class,
        'contributions' => Contribution::class, 'loans' => Loan::class, 'reservations' => Reservation::class, 'accounts' => Account::class];

    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function load(\DateTimeImmutable $day): array
    {
        if ((int) $day->format('Y') < 1001 || (int) $day->format('Y') > 9998) {
            throw new InvalidDemo('Demo date must be within years 1001–9998.');
        }
        return $this->em->wrapInTransaction(fn () => $this->populate($day->setTime(0, 0)));
    }

    private function populate(\DateTimeImmutable $day): array
    {
        foreach ($this->counts() as $count) {
            if ($count !== 0) { throw new InvalidDemo('Demo requires an empty application database; existing data was preserved.'); }
        }
        $libraries = $this->libraries();
        $plans = $this->plans();
        $members = $this->members($plans, $day);
        $copies = $this->catalogue($libraries, $this->people());
        $this->loans($members, $copies, $day);
        $this->em->flush();
        return $this->counts();
    }

    private function counts(): array
    {
        return array_map(fn ($class) => $this->em->getRepository($class)->count([]), self::TABLES);
    }

    private function libraries(): array
    {
        $items = [new Library('NORD', 'Médiathèque du Nord'), new Library('SUD', 'Médiathèque du Sud')];
        foreach ($items as $item) { $this->em->persist($item); }
        return $items;
    }

    private function plans(): array
    {
        $items = [new SubscriptionPlan('STANDARD', 'Standard', 3, 21),
            new SubscriptionPlan('PLUS', 'Passion lecture', 5, 28), new SubscriptionPlan('ETUDIANT', 'Étudiant', 2, 14)];
        foreach ($items as $item) { $this->em->persist($item); }
        return $items;
    }

    private function members(array $plans, \DateTimeImmutable $day): array
    {
        $items = [];
        for ($i = 1; $i <= 30; ++$i) {
            $start = $day->modify($i > 28 ? '+7 days' : '-1 year');
            $end = $day->modify($i > 24 && $i <= 28 ? '-10 days' : '+1 year');
            $member = new Member(sprintf('DEMO-%03d', $i), sprintf('Adhérent Démo %02d', $i), $plans[($i - 1) % 3], $start, $end);
            $this->em->persist($member);
            $items[] = $member;
        }
        return $items;
    }

    private function people(): array
    {
        $people = [];
        for ($i = 1; $i <= 60; ++$i) {
            $person = new Contributor(sprintf('Contributeur Démo %02d', $i));
            $this->em->persist($person);
            $people[] = $person;
        }
        return $people;
    }

    private function catalogue(array $libraries, array $people): array
    {
        $copies = [];
        for ($i = 1; $i <= 300; ++$i) {
            $kind = match (true) { $i <= 200 => MediaKind::Book, $i <= 260 => MediaKind::Comic, default => MediaKind::Dvd };
            $work = new Work($this->title($i), $kind);
            $this->em->persist($work);
            $copies = array_merge($copies, $this->copies($this->edition($work, $people, $i, 2024), $libraries, $i, 'A'));
            if ($i % 30 === 0) {
                $copies = array_merge($copies, $this->copies($this->edition($work, $people, $i, 2025), $libraries, $i, 'B'));
            }
        }
        return $copies;
    }

    private function title(int $i): string
    {
        $titles = ['Les Jardins oubliés', 'Atlas des étoiles', 'Carnets de voyage', 'Les Saveurs du marché',
            'La Maison des histoires', 'Le Secret des dunes', 'Mémoire des ruelles', 'Un Été au port', 'Les Voix du vent', 'Au Fil des saisons'];
        $places = ['Agadir', 'Essaouira', 'Marrakech', 'Fès', 'Rabat', 'Tanger', 'Ouarzazate', 'Tétouan', 'Casablanca', 'Taroudant'];
        return $titles[($i - 1) % 10].' — '.$places[intdiv(($i - 1) % 100, 10)].', tome '.(intdiv($i - 1, 100) + 1);
    }

    private function edition(Work $work, array $people, int $i, int $year): Edition
    {
        $edition = new Edition($work, publisher: $year === 2024 ? 'Éditions Démo Atlas' : 'Éditions Démo Horizon', year: $year);
        $this->em->persist($edition);
        $roles = match ($work->getKind()) {
            MediaKind::Book => [[$people[$i % 30], ContributorRole::Author]],
            MediaKind::Comic => [[$people[$i % 30], ContributorRole::Author], [$people[40 + $i % 10], ContributorRole::Illustrator]],
            MediaKind::Dvd => [[$people[50 + $i % 10], ContributorRole::Director]],
        };
        if ($work->getKind() === MediaKind::Book && $i % 5 === 0) { $roles[] = [$people[($i + 1) % 30], ContributorRole::Author]; }
        if ($work->getKind() === MediaKind::Book && $i % 10 === 0) { $roles[] = [$people[30 + intdiv($i, 10) % 10], ContributorRole::Translator]; }
        foreach ($roles as [$person, $role]) { $this->em->persist(new Contribution($edition, $person, $role)); }
        return $edition;
    }

    private function copies(Edition $edition, array $libraries, int $i, string $version): array
    {
        $condition = match (true) { $i % 50 === 0 => CopyCondition::Lost, $i % 40 === 0 => CopyCondition::Damaged, default => CopyCondition::Good };
        $items = [new Copy($edition, $libraries[0], sprintf('N-%03d-%s', $i, $version)),
            new Copy($edition, $libraries[1], sprintf('S-%03d-%s', $i, $version), $condition)];
        foreach ($items as $item) { $this->em->persist($item); }
        return $items;
    }

    private function loans(array $members, array $copies, \DateTimeImmutable $day): void
    {
        for ($i = 0; $i < 20; ++$i) {
            $offset = match (true) { $i < 10 => '-45 days', $i < 16 => '-2 days', default => '-40 days' };
            $loan = new Loan($members[$i], $copies[$i], $day->modify($offset));
            if ($i < 10) { $loan->returnOn($day->modify('-35 days')); }
            $this->em->persist($loan);
        }
    }
}
