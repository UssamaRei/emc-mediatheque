<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\{Edition, Work};
use App\Enum\MediaKind;
use App\Exception\InvalidCatalogue;
use App\Value\Isbn;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IsbnTest extends TestCase
{
    #[DataProvider('validCodes')]
    public function testNormalizesValidIsbn(string $input, string $expected): void
    {
        self::assertSame($expected, (new Isbn($input))->value);
        $edition = new Edition(new Work('Roman', MediaKind::Book), $input);
        self::assertSame($expected, $edition->getIsbn());
    }

    public static function validCodes(): iterable
    {
        yield 'isbn13' => ['9780306406157', '9780306406157'];
        yield 'isbn10' => ['0306406152', '9780306406157'];
        yield 'isbn10 with X' => ['0-8044-2957-x', '9780804429573'];
        yield 'spaces and hyphens' => [" 978-0 306-40615-7\t", '9780306406157'];
        yield '979 prefix' => ['9791090636071', '9791090636071'];
        yield 'zero check digit' => ['9780000000040', '9780000000040'];
    }

    #[DataProvider('invalidCodes')]
    public function testRejectsInvalidIsbn(string $input): void
    {
        $this->expectException(InvalidCatalogue::class);
        new Isbn($input);
    }

    #[DataProvider('invalidCodes')]
    public function testEditionRejectsInvalidIsbn(string $input): void
    {
        $this->expectException(InvalidCatalogue::class);
        new Edition(new Work('Roman', MediaKind::Book), $input);
    }

    public static function invalidCodes(): iterable
    {
        foreach (['9780306406158', '0306406153', 'X306406152', '978030640615', '97803064061570',
            '4006381333931', '978030640615X', '978_0306406157', 'not-an-isbn', '---'] as $code) {
            yield $code => [$code];
        }
    }

    public function testValueObjectRejectsEmptyInput(): void
    {
        $this->expectException(InvalidCatalogue::class);
        new Isbn('');
    }
}
