<?php

namespace App\Exports;

use App\Models\DailyRoomRevenue;
use App\Support\DateRange;
use App\Support\Period;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class DailyRevenueExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public function __construct(private readonly Period $period) {}

    public function headings(): array
    {
        return ['Tanggal', 'Room Available', 'Room Sold', 'Occ %', 'ARR', 'RevPAR', 'Room Revenue', 'Complimentary', 'House Use', 'Diubah oleh'];
    }

    public function array(): array
    {
        return DateRange::within(DailyRoomRevenue::with(['creator', 'updater']), 'business_date', $this->period->from, $this->period->to)
            ->orderBy('business_date')
            ->get()
            ->map(fn ($r) => [
                $r->business_date->format('d/m/Y'), $r->rooms_available, $r->rooms_sold,
                round($r->occupancy() * 100, 2), round($r->arr()), round($r->revpar()),
                (float) $r->room_revenue, $r->complimentary, $r->house_use, $r->updater?->name ?? $r->creator?->name,
            ])->all();
    }
}
