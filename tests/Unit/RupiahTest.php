<?php

namespace Tests\Unit;

use App\Support\Rupiah;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RupiahTest extends TestCase
{
    public static function amounts(): array
    {
        return [
            ['0', 'Rp0,00'],
            ['-0.00', 'Rp0,00'],
            ['-0.99', '-Rp0,99'],
            ['+1200.5', '+Rp1.200,50'],
            ['9999999999999999.99', 'Rp9.999.999.999.999.999,99'],
        ];
    }

    #[DataProvider('amounts')]
    public function test_formats_decimal_strings_exactly(string $amount, string $expected): void
    {
        $this->assertSame($expected, Rupiah::format($amount));
    }

    public function test_excess_decimal_places_are_not_silently_rounded(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Rupiah::format('1.001');
    }
}
