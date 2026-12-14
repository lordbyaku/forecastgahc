<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class BudgetReportExport implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    private const MONTHS = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    public function __construct(private readonly array $report) {}

    public function title(): string
    {
        return 'Forecast vs Budget '.$this->report['year'];
    }

    public function headings(): array
    {
        return [
            'Bulan',
            'Room Forecast (input)', 'Room Booking (confirm)', 'Room Total', 'Budget Room', 'Variance Room', '% Room',
            'Banquet (confirm)', 'Budget Banquet', 'Variance Banquet', '% Banquet',
            'Total', 'Budget Total', 'Variance Total', '% Total',
            'Pipeline (inquiry s/d tentative)',
        ];
    }

    public function array(): array
    {
        $rows = [];
        foreach ($this->report['months'] as $m => $r) {
            $rows[] = $this->row(self::MONTHS[$m], $r);
        }
        $rows[] = $this->row('TOTAL '.$this->report['year'], $this->report['total']);

        return $rows;
    }

    private function row(string $label, array $r): array
    {
        $pct = fn (?float $v) => $v === null ? '' : round($v * 100, 1);

        return [
            $label,
            round($r['room_actual']), round($r['room_forecast']), round($r['room_total']), round($r['budget_room']), round($r['room_var']), $pct($r['room_pct']),
            round($r['banquet']), round($r['budget_banquet']), round($r['banquet_var']), $pct($r['banquet_pct']),
            round($r['total']), round($r['budget_total']), round($r['total_var']), $pct($r['total_pct']),
            round($r['pipeline']),
        ];
    }
}
