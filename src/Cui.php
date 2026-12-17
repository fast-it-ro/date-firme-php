<?php

declare(strict_types=1);

namespace MentorSync\DateFirme;

/**
 * Romanian fiscal code (CUI/CIF) helpers. Offline: no network call.
 */
final class Cui
{
    /** "RO 14.399.840" -> "14399840"; '' when it is not 2 to 10 digits. */
    public static function normalize(string $value): string
    {
        $v = strtoupper((string) preg_replace('/[\s.\-]+/', '', $value));
        $v = (string) preg_replace('/^RO/', '', $v);
        return preg_match('/^[1-9]\d{1,9}$/', $v) ? $v : '';
    }

    /** True when the code is well formed and its control digit matches. */
    public static function isValid(string $value): bool
    {
        $cui = self::normalize($value);
        if ($cui === '') {
            return false;
        }
        $body = str_pad(substr($cui, 0, -1), 9, '0', STR_PAD_LEFT);
        $key = '753217532';
        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $sum += (int) $body[$i] * (int) $key[$i];
        }
        $c = $sum * 10 % 11;
        return ($c === 10 ? 0 : $c) === (int) substr($cui, -1);
    }
}
