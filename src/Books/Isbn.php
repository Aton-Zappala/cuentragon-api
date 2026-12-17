<?php

declare(strict_types=1);

namespace App\Books;

final class Isbn
{
    /** Valida un ISBN-10 o ISBN-13 (con o sin guiones) y lo devuelve como ISBN-13; null si no es válido. */
    public static function toIsbn13(string $value): ?string
    {
        $isbn = strtoupper(str_replace(['-', ' '], '', $value));

        if (preg_match('/^97[89]\d{10}$/D', $isbn) === 1) {
            return self::checkDigit13(substr($isbn, 0, 12)) === $isbn[12] ? $isbn : null;
        }

        if (preg_match('/^\d{9}[\dX]$/D', $isbn) === 1 && self::checkDigit10(substr($isbn, 0, 9)) === $isbn[9]) {
            $base = '978' . substr($isbn, 0, 9);

            return $base . self::checkDigit13($base);
        }

        return null;
    }

    /** Solo los ISBN-13 con prefijo 978 tienen equivalente ISBN-10. */
    public static function toIsbn10(string $isbn13): ?string
    {
        if (!str_starts_with($isbn13, '978')) {
            return null;
        }

        $base = substr($isbn13, 3, 9);

        return $base . self::checkDigit10($base);
    }

    private static function checkDigit13(string $base): string
    {
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $base[$i] * ($i % 2 === 0 ? 1 : 3);
        }

        return (string) ((10 - $sum % 10) % 10);
    }

    private static function checkDigit10(string $base): string
    {
        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $sum += (int) $base[$i] * (10 - $i);
        }
        $digit = (11 - $sum % 11) % 11;

        return $digit === 10 ? 'X' : (string) $digit;
    }
}
