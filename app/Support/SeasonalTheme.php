<?php

namespace App\Support;

class SeasonalTheme
{
    public static function previewMode(): ?string
    {
        if (! app()->isLocal() && ! auth()->user()?->is_admin) {
            return null;
        }

        $value = request()->query('preview_newyear');
        if ($value === 'eve') {
            return 'eve';
        }
        if ($value === '1' || $value === 'true') {
            return 'day';
        }

        return null;
    }

    public static function isNewYear(): bool
    {
        if (self::previewMode() !== null) {
            return true;
        }

        $now = now();

        return ($now->month === 12 && $now->day === 31)
            || ($now->month === 1 && $now->day === 1);
    }

    public static function isNewYearEve(): bool
    {
        $preview = self::previewMode();
        if ($preview !== null) {
            return $preview === 'eve';
        }

        $now = now();

        return $now->month === 12 && $now->day === 31;
    }

    public static function isXmas(): bool
    {
        if (self::isNewYear()) {
            return false;
        }

        $now = now();

        return $now->month === 12 && $now->day < 31;
    }

    public static function newYearTarget(): int
    {
        $now = now();

        return $now->month === 12 ? $now->year + 1 : $now->year;
    }
}
