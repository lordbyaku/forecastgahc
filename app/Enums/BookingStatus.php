<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Inquiry = 'inquiry';
    case Lead = 'lead';
    case Tentative = 'tentative';
    case Confirm = 'confirm';
    case Cancel = 'cancel';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Kelas warna badge Tailwind. */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Inquiry => 'bg-slate-100 text-slate-700',
            self::Lead => 'bg-blue-50 text-blue-800',
            self::Tentative => 'bg-amber-50 text-amber-800',
            self::Confirm => 'bg-emerald-50 text-emerald-800',
            self::Cancel => 'bg-red-50 text-red-800',
        };
    }

    /** Status yang tetap memakai ruang meeting (dipakai cek bentrok). */
    public static function blocking(): array
    {
        return [self::Tentative->value, self::Confirm->value];
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }
}
