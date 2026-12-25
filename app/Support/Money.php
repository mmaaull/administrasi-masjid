<?php

namespace App\Support;

use InvalidArgumentException;

final class Money
{
    public static function normalize(string $value): string
    {
        if (! preg_match('/\A([+-]?)(0|[1-9][0-9]{0,15})(?:\.([0-9]{1,2}))?\z/', $value, $parts)) {
            throw new InvalidArgumentException('Nominal harus berada dalam kapasitas DECIMAL(18,2) tanpa pemisah ribuan.');
        }
        $fraction = str_pad($parts[3] ?? '', 2, '0');
        if ($parts[2] === '0' && $fraction === '00') {
            return '0.00';
        }

        return ($parts[1] === '-' ? '-' : '').$parts[2].'.'.$fraction;
    }

    public static function nonNegative(string $value): string
    {
        $amount = self::normalize($value);
        if (bccomp($amount, '0.00', 2) < 0) {
            throw new InvalidArgumentException('Nominal tidak boleh negatif.');
        }

        return $amount;
    }

    public static function positive(string $value): string
    {
        $amount = self::normalize($value);
        if (bccomp($amount, '0.00', 2) <= 0) {
            throw new InvalidArgumentException('Nominal harus lebih dari nol.');
        }

        return $amount;
    }

    public static function add(string $left, string $right): string
    {
        return self::normalize(bcadd(self::normalize($left), self::normalize($right), 2));
    }

    public static function subtract(string $left, string $right): string
    {
        return self::normalize(bcsub(self::normalize($left), self::normalize($right), 2));
    }

    public static function sum(array $amounts): string
    {
        $sum = '0.00';
        foreach ($amounts as $amount) {
            if (! is_string($amount)) {
                throw new InvalidArgumentException('Nominal harus berupa string desimal.');
            }
            $sum = self::add($sum, $amount);
        }

        return $sum;
    }
}
