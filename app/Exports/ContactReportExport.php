<?php

namespace App\Exports;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class ContactReportExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithHeadings
{
    public function __construct(private readonly array $rows) {}

    public function headings(): array
    {
        return ['No', 'Nama Company', 'PIC', 'No. Telepon PIC', 'Segment', 'Sales', 'Jumlah Booking', 'Tanggal Terakhir', 'Status Terakhir'];
    }

    public function array(): array
    {
        $out = [];
        foreach ($this->rows as $i => $r) {
            $out[] = [
                $i + 1, $r['company'], $r['pic'] ?: '-', $r['phone'] ?: '-', $r['segment'] ?? '-', $r['sales'] ?: '-',
                $r['bookings'], $r['last_date'] ? Carbon::parse($r['last_date'])->format('d/m/Y') : '-', $r['last_status']->label(),
            ];
        }

        return $out;
    }

    /** Nomor telepon disimpan sebagai teks supaya angka 0 di depan tidak hilang. */
    public function columnFormats(): array
    {
        return ['D' => NumberFormat::FORMAT_TEXT];
    }
}
