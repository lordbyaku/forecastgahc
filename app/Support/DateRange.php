<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * Filter tanggal yang aman untuk MySQL (kolom DATE) maupun SQLite (teks "Y-m-d H:i:s").
 * Selalu memakai batas bawah ">= tanggal" dan batas atas "< tanggal berikutnya".
 */
class DateRange
{
    /** Kolom tanggal berada di antara $from dan $to (inklusif). */
    public static function within(Builder $query, string $column, CarbonInterface|string $from, CarbonInterface|string $to): Builder
    {
        return $query
            ->where($column, '>=', self::day($from))
            ->where($column, '<', self::day($to, 1));
    }

    /** Menginap (check_in–check_out) punya minimal satu malam di antara $from dan $to. */
    public static function stayOverlaps(Builder $query, CarbonInterface|string $from, CarbonInterface|string $to): Builder
    {
        return $query
            ->where('check_in', '<', self::day($to, 1))
            ->where('check_out', '>=', self::day($from, 1));
    }

    private static function day(CarbonInterface|string $date, int $addDays = 0): string
    {
        return CarbonImmutable::parse($date)->startOfDay()->addDays($addDays)->toDateString();
    }
}
