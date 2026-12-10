<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Rentang tanggal (date to date) untuk filter di semua modul.
 * Bawaan: bulan berjalan. Parameter lama `period=YYYY-MM` tetap diterima.
 */
final class Period
{
    public const MAX_DAYS = 731;

    public function __construct(public readonly CarbonImmutable $from, public readonly CarbonImmutable $to) {}

    public static function month(int $year, int $month): self
    {
        $from = CarbonImmutable::create($year, $month, 1);

        return new self($from, $from->endOfMonth()->startOfDay());
    }

    public static function thisMonth(): self
    {
        return self::month((int) now()->year, (int) now()->month);
    }

    public static function fromRequest(Request $request, string $fromKey = 'from', string $toKey = 'to', ?self $default = null): self
    {
        $default ??= self::thisMonth();
        $fromValue = (string) $request->query($fromKey, '');
        $toValue = (string) $request->query($toKey, '');

        if ($fromValue === '' && $toValue === '' && preg_match('/^(\d{4})-(\d{2})$/', (string) $request->query('period', ''), $m)
            && (int) $m[2] >= 1 && (int) $m[2] <= 12) {
            return self::month((int) $m[1], (int) $m[2]);
        }

        $from = self::parse($fromValue) ?? $default->from;
        $to = self::parse($toValue) ?? ($fromValue !== '' && self::parse($fromValue) ? $from->endOfMonth()->startOfDay() : $default->to);
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }
        if ($from->diffInDays($to) > self::MAX_DAYS) {
            $to = $from->addDays(self::MAX_DAYS);
        }

        return new self($from, $to);
    }

    private static function parse(string $value): ?CarbonImmutable
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }

        return $date && $date->format('Y-m-d') === $value && $date->year >= 2000 && $date->year <= 2100 ? $date : null;
    }

    public function isFullMonth(): bool
    {
        return $this->from->day === 1 && $this->from->isSameMonth($this->to) && $this->to->day === $this->to->daysInMonth;
    }

    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to) + 1;
    }

    /** @return list<array{0: int, 1: int}> pasangan [tahun, bulan] yang tercakup rentang ini */
    public function months(): array
    {
        $out = [];
        for ($d = $this->from->startOfMonth(); $d->lte($this->to); $d = $d->addMonth()) {
            $out[] = [(int) $d->year, (int) $d->month];
        }

        return $out;
    }

    public function label(): string
    {
        if ($this->isFullMonth()) {
            return $this->from->translatedFormat('F Y');
        }
        if ($this->from->equalTo($this->to)) {
            return $this->from->translatedFormat('j F Y');
        }
        if ($this->from->isSameMonth($this->to)) {
            return $this->from->format('j').'–'.$this->to->translatedFormat('j F Y');
        }

        return $this->from->translatedFormat($this->from->year === $this->to->year ? 'j M' : 'j M Y').' – '.$this->to->translatedFormat('j M Y');
    }

    /** Untuk nama file export. */
    public function slug(): string
    {
        return $this->isFullMonth() ? $this->from->format('Y-m') : $this->from->format('Y-m-d').'_'.$this->to->format('Y-m-d');
    }

    public function query(string $fromKey = 'from', string $toKey = 'to'): array
    {
        return [$fromKey => $this->from->toDateString(), $toKey => $this->to->toDateString()];
    }

    /** Pilihan cepat di filter. @return array<string, self> */
    public static function presets(): array
    {
        $today = CarbonImmutable::today();
        $lastMonth = $today->startOfMonth()->subMonth();

        return [
            'Hari ini' => new self($today, $today),
            'Minggu ini' => new self($today->startOfWeek(), $today->endOfWeek()->startOfDay()),
            'Bulan ini' => self::month($today->year, $today->month),
            'Bulan lalu' => self::month($lastMonth->year, $lastMonth->month),
            'Tahun ini' => new self($today->startOfYear(), $today->endOfYear()->startOfDay()),
        ];
    }

    public function equals(self $other): bool
    {
        return $this->from->equalTo($other->from) && $this->to->equalTo($other->to);
    }
}
