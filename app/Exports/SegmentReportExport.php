<?php

namespace App\Exports;

use App\Support\Period;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class SegmentReportExport implements WithMultipleSheets
{
    public function __construct(private readonly array $report, private readonly ?Period $period = null) {}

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

        $period = $this->period?->label() ?? $r['from']->format('d-m-Y').' - '.$r['to']->format('d-m-Y');

        $salesRows = array_map(fn ($p) => [
            $p['name'], $p['bookings'], $p['room_nights'], round($p['room_revenue']), round($p['banquet_revenue']),
            $p['pax'], round($p['total']), $pct($p['share']), round($p['pipeline']),
        ], $r['sales']);

        $segNames = array_column($r['matrix_segments'], 'name');
        $matrix = [];
        foreach ($r['sales'] as $p) {
            if ($p['total'] <= 0) {
                continue;
            }
            $line = [$p['name']];
            foreach ($r['matrix_segments'] as $seg) {
                $line[] = round($p['by_segment'][$seg['id']] ?? 0);
            }
            $line[] = round($p['total']);
            $matrix[] = $line;
        }

        return [
            $this->sheet("Ringkasan {$period}", ['Segment', 'Booking', 'Room Nights', 'Room Revenue', 'ARR', 'Banquet Revenue', 'Pax', 'Total', '% Share', 'Pipeline'], $summary),
            $this->sheet('Sumber Pendapatan', ['Segment', 'Jenis', 'Sumber (tipe kamar / function)', 'Qty (RN / pax)', 'Revenue', '% dari segment'], $detail),
            $this->sheet('Top Company', ['Segment', 'Company', 'Revenue'], $companies),
            $this->sheet('Sales Performance', ['Sales', 'Booking', 'Room Nights', 'Room Revenue', 'Banquet Revenue', 'Pax', 'Total', '% Share', 'Pipeline'], $salesRows),
            $this->sheet('Sales x Segment', array_merge(['Sales'], $segNames, ['Total']), $matrix),
        ];
    }

    private function sheet(string $title, array $headings, array $rows): object
    {
        return new class(mb_substr(str_replace(['/', '\\', '?', '*', '[', ']', ':'], '-', $title), 0, 31), $headings, $rows) implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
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
