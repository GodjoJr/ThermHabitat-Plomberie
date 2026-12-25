<?php

namespace App\Quote;

final class PhoneNormalizer
{
    /** @return string|null numéro au format +33612345678, ou null s'il n'est pas valide */
    public static function normalize(string $raw): ?string
    {
        $digits = (string) preg_replace('/[^\d+]/', '', str_replace('(0)', '', $raw));
        $digits = (string) preg_replace('/^(\+33|0033)0?/', '0', $digits);

        return preg_match('/^0[1-9]\d{8}$/', $digits) ? '+33'.substr($digits, 1) : null;
    }
}
