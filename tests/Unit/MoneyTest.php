<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    /**
     * @dataProvider validAmounts
     */
    public function test_it_parses_amounts_without_rounding_errors(string $input, int $cents): void
    {
        $this->assertSame($cents, Money::toCents($input));
    }

    /**
     * @return array<string, array{string, int}>
     */
    public function validAmounts(): array
    {
        return [
            'whole number' => ['12', 1200],
            'one decimal' => ['12.5', 1250],
            'two decimals' => ['12.05', 1205],
            'value that floats get wrong' => ['19.99', 1999],
            'less than one' => ['0.07', 7],
            'largest accepted' => ['9999999.99', 999999999],
        ];
    }

    /**
     * @dataProvider invalidAmounts
     */
    public function test_it_rejects_anything_else(string $input): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::toCents($input);
    }

    /**
     * @return array<string, array{string}>
     */
    public function invalidAmounts(): array
    {
        return [
            'empty' => [''],
            'negative' => ['-1'],
            'three decimals' => ['1.234'],
            'thousands separator' => ['1,000'],
            'scientific notation' => ['1e3'],
            'text' => ['abc'],
        ];
    }

    public function test_it_formats_cents_for_display_and_for_form_inputs(): void
    {
        $this->assertSame('$1,234,567.05', Money::format(123456705));
        $this->assertSame('$0.00', Money::format(0));
        $this->assertSame('1250.50', Money::toInput(125050));
    }
}
