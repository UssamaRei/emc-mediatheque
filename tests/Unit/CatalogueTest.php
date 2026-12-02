<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\{Contribution, Contributor, Copy, Edition, Library, Work};
use App\Enum\{ContributorRole, CopyCondition, MediaKind};
use App\Exception\InvalidCatalogue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CatalogueTest extends TestCase
{
    #[DataProvider('textFields')]
    public function testAcceptsAndTrimsRequiredText(callable $make, int $limit): void
    {
        self::assertSame('اسم Démo', $make(" \tاسم Démo\u{2003}"));
        self::assertSame(str_repeat('é', $limit), $make(str_repeat('é', $limit)));
        self::assertSame(str_repeat('🙂', $limit), $make(str_repeat('🙂', $limit)));
    }

    #[DataProvider('invalidText')]
    public function testRejectsInvalidRequiredText(callable $make, string $text): void
    {
        $this->expectException(InvalidCatalogue::class);
        $make($text);
    }

    public static function textFields(): iterable
    {
        yield 'library code' => [fn ($s) => (new Library($s, 'Nord'))->getCode(), 20];
        yield 'library name' => [fn ($s) => (new Library('NORD', $s))->getName(), 120];
        yield 'work title' => [fn ($s) => (new Work($s, MediaKind::Book))->getTitle(), 255];
        yield 'contributor name' => [fn ($s) => (new Contributor($s))->getName(), 160];
        yield 'inventory code' => [fn ($s) => (new Copy(
            new Edition(new Work('Roman', MediaKind::Book)), new Library('NORD', 'Nord'), $s,
        ))->getInventoryCode(), 40];
    }

    public static function invalidText(): iterable
    {
        foreach (self::textFields() as $name => [$make, $limit]) {
            $invalid = ['', " \t\u{2003}", str_repeat('é', $limit + 1), str_repeat('👩‍💻', $limit)];
            foreach ($invalid as $case => $text) {
                yield "$name: $case" => [$make, $text];
            }
        }
    }

    #[DataProvider('years')]
    public function testAcceptsOptionalYear(?int $year): void
    {
        $edition = new Edition(new Work('Roman', MediaKind::Book), year: $year);
        self::assertSame($year, $edition->getYear());
    }

    public static function years(): iterable
    {
        foreach ([null, 1, 2026, 9999] as $year) {
            yield [$year];
        }
    }

    #[DataProvider('invalidYears')]
    public function testRejectsInvalidYear(int $year): void
    {
        $this->expectException(InvalidCatalogue::class);
        new Edition(new Work('Roman', MediaKind::Book), year: $year);
    }

    public static function invalidYears(): iterable
    {
        foreach ([-1, 0, 10000, 32768] as $year) {
            yield [$year];
        }
    }

    public function testAcceptsMissingOrBlankMetadata(): void
    {
        foreach ([null, '', " \u{2003}"] as $text) {
            $edition = new Edition(new Work('DVD', MediaKind::Dvd), $text, $text);
            self::assertNull($edition->getIsbn());
            self::assertNull($edition->getPublisher());
            self::assertNull($edition->getYear());
        }
    }

    public function testTrimsPublisherAndAcceptsLengthLimit(): void
    {
        $work = new Work('Roman', MediaKind::Book);
        self::assertSame('Éditions Démo', (new Edition($work, publisher: ' Éditions Démo '))->getPublisher());
        $name = str_repeat('é', 255);
        self::assertSame($name, (new Edition($work, publisher: $name))->getPublisher());
    }

    public function testRejectsLongPublisher(): void
    {
        $this->expectException(InvalidCatalogue::class);
        new Edition(new Work('Roman', MediaKind::Book), publisher: str_repeat('é', 256));
    }

    public function testKeepsKindsAndCopyConditions(): void
    {
        foreach (MediaKind::cases() as $kind) {
            $work = new Work('Document', $kind);
            self::assertSame($kind, $work->getKind());
            foreach (CopyCondition::cases() as $condition) {
                $copy = new Copy(new Edition($work), new Library('NORD', 'Nord'), 'N-001', $condition);
                self::assertSame($condition, $copy->getCondition());
            }
        }
    }

    public function testKeepsContributorRolesAndRelations(): void
    {
        $edition = new Edition(new Work('Roman', MediaKind::Book));
        $person = new Contributor('Auteur Démo');
        foreach (ContributorRole::cases() as $role) {
            $credit = new Contribution($edition, $person, $role);
            self::assertSame($edition, $credit->getEdition());
            self::assertSame($person, $credit->getContributor());
            self::assertSame($role, $credit->getRole());
        }
    }

    #[DataProvider('enums')]
    public function testRejectsUnknownEnumValues(string $enum): void
    {
        $this->expectException(\ValueError::class);
        $enum::from('unknown');
    }

    public static function enums(): iterable
    {
        yield [MediaKind::class];
        yield [CopyCondition::class];
        yield [ContributorRole::class];
    }
}
