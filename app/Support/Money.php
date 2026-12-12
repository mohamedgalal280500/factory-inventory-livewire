<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Amounts are stored as integer cents. Parsing works on the text itself,
 * so a price never passes through a float on its way into the database.
 */
final class Money
{
    public const INPUT_PATTERN = '/^\d{1,7}(\.\d{1,2})?$/';

    public static function toCents(string $amount): int
    {
        if (preg_match(self::INPUT_PATTERN, $amount) !== 1) {
            throw new InvalidArgumentException("[{$amount}] is not a valid amount.");
        }

        [$units, $decimals] = array_pad(explode('.', $amount), 2, '0');

        return (int) $units * 100 + (int) str_pad($decimals, 2, '0');
    }

    public static function toInput(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }

    public static function format(int $cents): string
    {
        return '$'.number_format(intdiv($cents, 100)).sprintf('.%02d', $cents % 100);
    }
}
