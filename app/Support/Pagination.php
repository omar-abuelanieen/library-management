<?php

namespace App\Support;

class Pagination
{
    public const DEFAULT = 15;
    public const MAX = 100;

    public static function perPage(?int $requested): int
    {
        return min(max($requested ?: self::DEFAULT, 1), self::MAX);
    }
}
