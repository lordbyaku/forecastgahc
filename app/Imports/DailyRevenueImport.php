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
        foreach ($rows as $raw) {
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
                $row['business_date'] = is_numeric($date)
                    ? CarbonImmutable::instance(ExcelDate::excelToDateTimeObject($date))->toDateString()
                    : CarbonImmutable::parse((string) $date)->toDateString();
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
