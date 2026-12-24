<?php

namespace App\Support;

use InvalidArgumentException;

final class Rupiah
{
    /** Format a canonical decimal for display without converting it to floating point. */
    public static function format(string $amount): string
    {
        if (! preg_match('/\A([+-]?)([0-9]+)(?:\.([0-9]{1,2}))?\z/', $amount, $parts)) {
            throw new InvalidArgumentException('Nominal harus berupa desimal dengan maksimal dua angka pecahan.');
        }

        $whole = ltrim($parts[2], '0') ?: '0';
        $fraction = str_pad($parts[3] ?? '', 2, '0');
        $sign = $whole === '0' && $fraction === '00' ? '' : $parts[1];
        $grouped = preg_replace('/\B(?=(?:[0-9]{3})+\z)/', '.', $whole);

        return $sign.'Rp'.$grouped.','.$fraction;
    }
}
