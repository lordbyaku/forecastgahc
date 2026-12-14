<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Basis angka revenue: Nett (tanpa tax & service) atau Gross (termasuk tax & service).
 *
 * Sumber data: rate/paket di booking = GROSS, forecast revenue room = NETT, budget = NETT.
 * Semua dihitung ke basis yang sama supaya bisa dijumlah dan dibanding:
 * - Nett : booking ÷ (1 + tarif), forecast revenue room & budget apa adanya.
 * - Gross: booking apa adanya, forecast revenue room & budget × (1 + tarif).
 */
final class RevenueBasis
{
    public const NETT = 'nett';

    public const GROSS = 'gross';

    public const SESSION_KEY = 'revenue_basis';

    public static function rate(): float
    {
        return max(0.0, (float) config('app.tax_service_rate', 0.21));
    }

    public static function percentLabel(): string
    {
        return rtrim(rtrim(number_format(self::rate() * 100, 2, ',', '.'), '0'), ',').'%';
    }

    /** Dari query `basis`, diingat di session supaya pilihan terbawa antar halaman. */
    public static function fromRequest(Request $request): string
    {
        $value = $request->query('basis');
        if (in_array($value, [self::NETT, self::GROSS], true)) {
            if ($request->hasSession()) {
                $request->session()->put(self::SESSION_KEY, $value);
            }

            return $value;
        }

        $stored = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;

        return in_array($stored, [self::NETT, self::GROSS], true) ? $stored : self::NETT;
    }

    /** Pengali untuk nilai dari booking (gross). */
    public static function bookingFactor(string $basis): float
    {
        return $basis === self::GROSS ? 1.0 : 1 / (1 + self::rate());
    }

    /** Pengali untuk nilai yang sudah nett (forecast revenue room, budget). */
    public static function nettFactor(string $basis): float
    {
        return $basis === self::GROSS ? 1 + self::rate() : 1.0;
    }

    public static function label(string $basis): string
    {
        return $basis === self::GROSS
            ? 'Gross (termasuk tax & service '.self::percentLabel().')'
            : 'Nett (sudah dikurangi tax & service '.self::percentLabel().')';
    }
}
