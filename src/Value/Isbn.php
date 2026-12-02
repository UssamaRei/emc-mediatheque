<?php

declare(strict_types=1);

namespace App\Value;

use App\Exception\InvalidCatalogue;

final readonly class Isbn
{
    public string $value;

    public function __construct(string $input)
    {
        $code = strtoupper(preg_replace('/[\s-]+/u', '', $input) ?? '');
        if (preg_match('/^[0-9]{9}[0-9X]$/D', $code) && self::validTen($code)) {
            $base = '978'.substr($code, 0, 9);
            $code = $base.self::digit($base);
        }
        if (!preg_match('/^97[89][0-9]{10}$/D', $code) || self::digit(substr($code, 0, 12)) !== (int) $code[12]) {
            throw new InvalidCatalogue('ISBN must have a valid format and check digit.');
        }
        $this->value = $code;
    }

    private static function validTen(string $code): bool
    {
        $sum = 0;
        foreach (str_split($code) as $index => $digit) {
            $sum += ($digit === 'X' ? 10 : (int) $digit) * (10 - $index);
        }

        return $sum % 11 === 0;
    }

    private static function digit(string $base): int
    {
        $sum = 0;
        foreach (str_split($base) as $index => $digit) {
            $sum += (int) $digit * ($index % 2 === 0 ? 1 : 3);
        }

        return (10 - $sum % 10) % 10;
    }
}
