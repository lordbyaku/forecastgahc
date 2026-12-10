<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Support\DateRange;
use App\Support\Period;
use Illuminate\Support\Str;

/**
 * Report kontak: Nama Company, PIC, dan No. telepon PIC dari booking di periode.
 * Satu baris per kombinasi company + PIC + telepon (huruf besar/kecil & spasi diabaikan).
 */
class ContactReportService
{
    /** @param array{status?: ?string, sales?: ?int, q?: ?string} $filters */
    public function rows(Period $period, array $filters = []): array
    {
        $f = $period->from->toDateString();
        $t = $period->to->toDateString();

        $bookings = Booking::query()
            ->with(['sales:id,name', 'segment:id,name', 'rooms:id,booking_id,check_in', 'events:id,booking_id,event_date'])
            ->where(function ($q) use ($f, $t) {
                $q->whereHas('rooms', fn ($r) => DateRange::stayOverlaps($r, $f, $t))
                    ->orWhereHas('events', fn ($e) => DateRange::within($e, 'event_date', $f, $t));
            })
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['sales'] ?? null, fn ($q, $s) => $q->where('sales_id', $s))
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->where(fn ($w) => $w->where('company_name', 'like', "%{$s}%")
                ->orWhere('contact_name', 'like', "%{$s}%")->orWhere('contact_phone', 'like', "%{$s}%")))
            ->get();

        $rows = [];
        foreach ($bookings as $b) {
            $phone = trim((string) $b->contact_phone);
            $key = Str::lower(Str::squish($b->company_name)).'|'.Str::lower(Str::squish((string) $b->contact_name)).'|'.preg_replace('/\D/', '', $phone);
            $date = $b->firstDate();
            $row = $rows[$key] ?? [
                'company' => Str::squish($b->company_name),
                'pic' => Str::squish((string) $b->contact_name),
                'phone' => $phone,
                'segment' => $b->segment?->name,
                'sales' => [],
                'bookings' => 0,
                'last_date' => null,
                'last_status' => null,
                'booking_id' => $b->id,
            ];
            $row['bookings']++;
            if ($b->sales) {
                $row['sales'][$b->sales->id] = $b->sales->name;
            }
            if ($date && (! $row['last_date'] || $date > $row['last_date'])) {
                $row['last_date'] = $date;
                $row['last_status'] = $b->status;
                $row['booking_id'] = $b->id;
                $row['segment'] = $b->segment?->name ?? $row['segment'];
            }
            $rows[$key] = $row;
        }

        $rows = array_values(array_map(function ($r) {
            $r['sales'] = implode(', ', $r['sales']);
            $r['last_status'] ??= BookingStatus::Inquiry;

            return $r;
        }, $rows));
        usort($rows, fn ($a, $b) => [Str::lower($a['company']), Str::lower($a['pic'])] <=> [Str::lower($b['company']), Str::lower($b['pic'])]);

        return $rows;
    }
}
