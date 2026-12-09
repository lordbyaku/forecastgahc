<?php

namespace App\Support;

class Format
{
    /** Rp 1.234.567 */
    public static function rupiah(float|int|string|null $value): string
    {
        return 'Rp '.number_format((float) $value, 0, ',', '.');
    }

    /** Ringkas: Rp 1,99 M / Rp 543 jt */
    public static function short(float|int|string|null $value): string
    {
        $v = (float) $value;
        $abs = abs($v);
        if ($abs >= 1_000_000_000) {
            return 'Rp '.number_format($v / 1_000_000_000, 2, ',', '.').' M';
        }
        if ($abs >= 1_000_000) {
            return 'Rp '.number_format($v / 1_000_000, 1, ',', '.').' jt';
        }

        return self::rupiah($v);
    }

    public static function percent(float $ratio, int $decimals = 0): string
    {
        return number_format($ratio * 100, $decimals, ',', '.').'%';
    }

    /** Mengubah "1.234.567" atau "1234567,50" menjadi float. */
    public static function parseNumber(mixed $value): float
    {
        if (is_numeric($value)) {
            return (float) $value;
        }
        $clean = preg_replace('/[^\d,.-]/', '', (string) $value);
        $clean = str_replace('.', '', $clean);
        $clean = str_replace(',', '.', $clean);

        return (float) $clean;
    }
}
