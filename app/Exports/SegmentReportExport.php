<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class SegmentReportExport implements WithMultipleSheets
{
    public function __construct(private readonly array $report) {}

    public function sheets(): array
    {
        $r = $this->report;
        $pct = fn (float $v) => round($v * 100, 1);

        $summary = array_map(fn ($s) => [
            $s['name'], $s['bookings'], $s['room_nights'], round($s['room_revenue']), round($s['arr']),
            round($s['banquet_revenue']), $s['pax'], round($s['total']), $pct($s['share']), round($s['pipeline']),
        ], $r['segments']);
        $t = $r['total'];
        $summary[] = ['TOTAL', $t['bookings'], $t['room_nights'], round($t['room_revenue']), round($t['arr']), round($t['banquet_revenue']), $t['pax'], round($t['total']), 100, round($t['pipeline'])];

        $detail = [];
        foreach ($r['segments'] as $s) {
            foreach ($s['sources'] as $src) {
                $detail[] = [$s['name'], $src['type'], $src['name'], $src['qty'], round($src['revenue']), $pct($src['share'])];
            }
        }

        $companies = [];
        foreach ($r['segments'] as $s) {
            foreach ($s['top_companies'] as $name => $value) {
                $companies[] = [$s['name'], $name, round($value)];
            }
        }

        $period = $r['from']->format('m/Y').($r['from']->isSameMonth($r['to']) ? '' : ' - '.$r['to']->format('m/Y'));

        return [
            $this->sheet("Ringkasan {$period}", ['Segment', 'Booking', 'Room Nights', 'Room Revenue', 'ARR', 'Banquet Revenue', 'Pax', 'Total', '% Share', 'Pipeline'], $summary),
            $this->sheet('Sumber Pendapatan', ['Segment', 'Jenis', 'Sumber (tipe kamar / function)', 'Qty (RN / pax)', 'Revenue', '% dari segment'], $detail),
            $this->sheet('Top Company', ['Segment', 'Company', 'Revenue'], $companies),
        ];
    }

    private function sheet(string $title, array $headings, array $rows): object
    {
        return new class(substr(str_replace('/', '-', $title), 0, 31), $headings, $rows) implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
        {
            public function __construct(private string $title, private array $headings, private array $rows) {}

            public function array(): array
            {
                return $this->rows;
            }

            public function headings(): array
            {
                return $this->headings;
            }

            public function title(): string
            {
                return $this->title;
            }
        };
    }
}
