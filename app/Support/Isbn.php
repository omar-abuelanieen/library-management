<?php
// app/Support/Isbn.php
namespace App\Support;

final class Isbn
{
    // بيرجّع ISBN-13 منضّف، أو null لو الرقم مش صالح
    public static function normalize(string $value): ?string
    {
        $clean = strtoupper(preg_replace('/[\s-]+/', '', $value) ?? '');

        return match (strlen($clean)) {
            13 => self::isValid13($clean) ? $clean : null,
            10 => self::isValid10($clean) ? self::to13($clean) : null,
            default => null,
        };
    }

    private static function isValid13(string $isbn): bool
    {
        return ctype_digit($isbn) && self::check13(substr($isbn, 0, 12)) === (int) $isbn[12];
    }

    // خانة التحقق في ISBN-13: الأرقام بأوزان 1 و3 بالتبادل
    private static function check13(string $first12): int
    {
        $sum = 0;

        foreach (str_split($first12) as $i => $digit) {
            $sum += (int) $digit * ($i % 2 === 0 ? 1 : 3);
        }

        return (10 - $sum % 10) % 10;
    }

    // ISBN-10: الأرقام بأوزان 10 لـ 1، والمجموع لازم يقبل القسمة على 11 (و X معناها 10)
    private static function isValid10(string $isbn): bool
    {
        if (! preg_match('/^\d{9}[\dX]$/', $isbn)) {
            return false;
        }

        $sum = 0;

        foreach (str_split($isbn) as $i => $char) {
            $sum += ($char === 'X' ? 10 : (int) $char) * (10 - $i);
        }

        return $sum % 11 === 0;
    }

    private static function to13(string $isbn10): string
    {
        $first12 = '978'.substr($isbn10, 0, 9);

        return $first12.self::check13($first12);
    }
}
