<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Entity\{Contribution, Contributor, Copy, Edition, Library, Work};
use App\Enum\{ContributorRole, CopyCondition, MediaKind};
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\{ForeignKeyConstraintViolationException, UniqueConstraintViolationException};
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class CatalogueStorageTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private Connection $db;
    private Library $library;
    private Work $work;
    private Edition $edition;
    private Contributor $person;
    private Copy $copy;
    private Contribution $credit;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->db = $this->em->getConnection();
        self::assertSame('emc_mediatheque_test', $this->db->getDatabase());
        $this->db->beginTransaction();
        $this->seed();
    }

    protected function tearDown(): void
    {
        if (isset($this->db) && $this->db->isTransactionActive()) {
            $this->db->rollBack();
        }
        parent::tearDown();
    }

    private function seed(): void
    {
        $this->library = new Library('NORD', 'Médiathèque Nord');
        $this->work = new Work('رحلة — Le Voyage des dunes', MediaKind::Book);
        $this->edition = new Edition($this->work, '9780306406157', 'Éditions Démo', 2025);
        $this->person = new Contributor('Auteur Démo');
        $this->copy = new Copy($this->edition, $this->library, 'N-001');
        $this->credit = new Contribution($this->edition, $this->person, ContributorRole::Author);
        foreach ([$this->library, $this->work, $this->edition, $this->person, $this->copy, $this->credit] as $item) {
            $this->em->persist($item);
        }
        $this->em->flush();
    }

    public function testHydratesCatalogueWithUnicodeAndEnums(): void
    {
        $id = $this->copy->getId();
        $this->em->clear();
        $copy = $this->em->find(Copy::class, $id);
        self::assertSame('N-001', $copy->getInventoryCode());
        self::assertSame(CopyCondition::Good, $copy->getCondition());
        self::assertSame('NORD', $copy->getLibrary()->getCode());
        self::assertSame('رحلة — Le Voyage des dunes', $copy->getEdition()->getWork()->getTitle());
        self::assertSame(MediaKind::Book, $copy->getEdition()->getWork()->getKind());
        self::assertSame('9780306406157', $copy->getEdition()->getIsbn());
        self::assertSame(2025, $copy->getEdition()->getYear());
    }

    public function testAllowsCopiesInDifferentLibrariesAndSeveralRoles(): void
    {
        $south = new Library('SUD', 'Médiathèque Sud');
        $copy = new Copy($this->edition, $south, 'S-001', CopyCondition::Damaged);
        $credit = new Contribution($this->edition, $this->person, ContributorRole::Translator);
        foreach ([$south, $copy, $credit] as $item) {
            $this->em->persist($item);
        }
        $this->em->flush();
        $this->em->clear();
        self::assertSame('SUD', $this->em->find(Copy::class, $copy->getId())->getLibrary()->getCode());
        self::assertSame(ContributorRole::Translator, $this->em->find(Contribution::class, $credit->getId())->getRole());
    }

    public function testAllowsMissingIsbnAndHomonyms(): void
    {
        $work = new Work($this->work->getTitle(), MediaKind::Book);
        foreach ([$work, new Contributor($this->person->getName()), new Edition($work), new Edition($work)] as $item) {
            $this->em->persist($item);
        }
        $this->em->flush();
        self::assertSame(2, $this->em->getRepository(Edition::class)->count(['isbn' => null]));
        self::assertSame(2, $this->em->getRepository(Contributor::class)->count(['name' => 'Auteur Démo']));
    }

    #[DataProvider('duplicateKinds')]
    public function testRejectsDuplicates(string $kind): void
    {
        $duplicate = match ($kind) {
            'library' => new Library('NORD', 'Autre site'),
            'isbn' => new Edition($this->work, '0-306-40615-2'),
            'copy' => new Copy($this->edition, $this->library, 'N-001'),
            'credit' => new Contribution($this->edition, $this->person, ContributorRole::Author),
        };
        $this->em->persist($duplicate);
        $this->expectException(UniqueConstraintViolationException::class);
        $this->em->flush();
    }

    public static function duplicateKinds(): iterable
    {
        foreach (['library', 'isbn', 'copy', 'credit'] as $kind) {
            yield $kind => [$kind];
        }
    }

    #[DataProvider('parents')]
    public function testRejectsDeletingReferencedObjects(string $table, string $property): void
    {
        $id = $this->{$property}->getId();
        $this->expectException(ForeignKeyConstraintViolationException::class);
        $this->db->executeStatement("DELETE FROM $table WHERE id = ?", [$id]);
    }

    public static function parents(): iterable
    {
        yield ['library', 'library'];
        yield ['work', 'work'];
        yield ['edition', 'edition'];
        yield ['contributor', 'person'];
    }

    #[DataProvider('missingReferences')]
    public function testRejectsMissingReferences(string $table, array $columns, array $values): void
    {
        $values = array_map(fn ($v) => $v === 'edition' ? $this->edition->getId() : $v, $values);
        $values = array_map(fn ($v) => $v === 'library' ? $this->library->getId() : $v, $values);
        $values = array_map(fn ($v) => $v === 'person' ? $this->person->getId() : $v, $values);
        $this->expectException(ForeignKeyConstraintViolationException::class);
        $this->db->insert($table, array_combine($columns, $values));
    }

    public static function missingReferences(): iterable
    {
        yield ['edition', ['work_id'], [2147483647]];
        yield ['copy', ['edition_id', 'library_id', 'inventory_code', 'physical_condition'], [2147483647, 'library', 'BAD', 'good']];
        yield ['copy', ['edition_id', 'library_id', 'inventory_code', 'physical_condition'], ['edition', 2147483647, 'BAD', 'good']];
        yield ['contribution', ['edition_id', 'contributor_id', 'role'], [2147483647, 'person', 'author']];
        yield ['contribution', ['edition_id', 'contributor_id', 'role'], ['edition', 2147483647, 'author']];
    }

    public function testDeletesObjectsWithoutDependants(): void
    {
        $items = [new Library('VIDE', 'Vide'), new Work('Sans édition', MediaKind::Comic), new Contributor('Sans crédit')];
        foreach ($items as $item) {
            $this->em->persist($item);
        }
        $this->em->flush();
        foreach ($items as $item) {
            $this->em->remove($item);
        }
        $this->em->flush();
        self::assertSame(1, $this->em->getRepository(Library::class)->count([]));
    }
}
