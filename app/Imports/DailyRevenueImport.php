<?php

namespace App\Imports;

use App\Support\Format;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Membaca file export VHP (xlsx/csv) dengan kolom:
 * business_date, rooms_available, rooms_sold, room_revenue, complimentary, house_use
 */
class DailyRevenueImport
{
    public const HEADERS = ['business_date', 'rooms_available', 'rooms_sold', 'room_revenue', 'complimentary', 'house_use'];

    /** @return list<array<string, mixed>> */
    /** Batas baris per file supaya preview di sesi tetap ringan (± 1 tahun). */
    public const MAX_ROWS = 400;

    /**
     * Tanggal dari VHP/Excel: serial Excel, "2026-12-06", atau format Indonesia "06/12/2026" / "06-12-2026"
     * (hari dulu, bukan format Amerika).
     */
    public static function parseDate(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return CarbonImmutable::instance($value)->toDateString();
        }
        if (is_numeric($value)) {
            return CarbonImmutable::instance(ExcelDate::excelToDateTimeObject((float) $value))->toDateString();
        }
        $text = trim((string) $value);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'd/m/y', 'Y/m/d'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!'.$format, $text);
            $errors = \DateTimeImmutable::getLastErrors();
            if ($date && (! $errors || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $date->format('Y-m-d');
            }
        }
        // Teks seperti "6 Dec 2026" / "2026-12-06 00:00:00".
        if (preg_match('/[a-z]/i', $text) || preg_match('/^\d{4}-\d{2}-\d{2}[ T]/', $text)) {
            return CarbonImmutable::parse($text)->toDateString();
        }

        throw new \InvalidArgumentException('Tanggal tidak dikenali: '.$text);
    }

    public function parse(UploadedFile $file): array
    {
        $sheets = Excel::toArray(new class {}, $file);
        $rows = $sheets[0] ?? [];
        if (! $rows) {
            return [];
        }

        $header = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($rows));
        $index = array_flip($header);

        $result = [];
        foreach (array_slice($rows, 0, self::MAX_ROWS) as $raw) {
            if (! array_filter($raw, fn ($v) => $v !== null && $v !== '')) {
                continue;
            }
            $get = fn (string $key) => isset($index[$key]) ? ($raw[$index[$key]] ?? null) : null;

            $row = [
                'business_date' => null,
                'rooms_available' => (int) $get('rooms_available'),
                'rooms_sold' => (int) $get('rooms_sold'),
                'room_revenue' => Format::parseNumber($get('room_revenue')),
                'complimentary' => (int) $get('complimentary'),
                'house_use' => (int) $get('house_use'),
                'error' => null,
            ];

            try {
                $date = $get('business_date');
                $row['business_date'] = self::parseDate($date);
            } catch (\Throwable) {
                $row['error'] = 'Tanggal tidak valid';
            }

            if (! $row['error'] && $row['rooms_available'] <= 0) {
                $row['error'] = 'Room available kosong';
            } elseif (! $row['error'] && $row['rooms_sold'] > $row['rooms_available']) {
                $row['error'] = 'Room sold > room available';
            } elseif (! $row['error'] && $row['business_date'] > now()->toDateString()) {
                $row['error'] = 'Tanggal di masa depan';
            }

            $result[] = $row;
        }

        return $result;
    }
}
