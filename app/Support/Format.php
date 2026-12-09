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

    /**
     * Mengubah angka format Indonesia menjadi float.
     * "350.000" → 350000, "1.250.000,50" → 1250000.5, "Rp 65.000.000" → 65000000.
     * Titik dianggap pemisah ribuan, kecuali pola desimal mesin seperti "500000.00".
     */
    public static function parseNumber(mixed $value): float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }
        $clean = preg_replace('/[^\d,.-]/', '', trim((string) $value));
        if ($clean === '' || $clean === '-') {
            return 0.0;
        }
        // Angka dari sistem/CSV: satu titik diikuti 1-2 digit desimal, tanpa koma ("500000.00").
        if (preg_match('/^-?\d+\.\d{1,2}$/', $clean)) {
            return (float) $clean;
        }
        $clean = str_replace('.', '', $clean);
        $clean = str_replace(',', '.', $clean);

        return (float) $clean;
    }
}
