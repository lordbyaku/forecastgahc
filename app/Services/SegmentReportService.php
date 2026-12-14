<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\BookingEvent;
use App\Models\BookingRoom;
use App\Models\Segment;
use App\Support\DateRange;
use App\Support\RevenueBasis;
use Carbon\CarbonImmutable;

/**
 * Laporan pendapatan per segment: dari mana saja pendapatan tiap segment berasal.
 *
 * - Room    : booking confirm, dihitung per malam yang jatuh di periode (rate x kamar), dirinci per tipe kamar.
 * - Banquet : acara confirm di periode (pax x paket rate), dirinci per type of function.
 * - Pipeline: inquiry s/d tentative di periode (belum dihitung ke total).
 * Angka room memakai rate booking saja; input Forecast Revenue Room tidak punya segment.
 * Sales Performance: angka yang sama dikelompokkan per sales, plus matriks sales × segment.
 * Basis nett: nilai booking (gross) dibagi (1 + tarif tax & service).
 */
class SegmentReportService
{
    public const NO_SEGMENT = 'Tanpa segment';

    public function report(CarbonImmutable $from, CarbonImmutable $to, string $basis = RevenueBasis::NETT): array
    {
        $factor = RevenueBasis::bookingFactor($basis);
        $people = [];
        $matrix = [];
        $segments = [];
        $blank = fn (string $name, int $order) => [
            'name' => $name, 'order' => $order,
            'room_revenue' => 0.0, 'room_nights' => 0, 'banquet_revenue' => 0.0, 'pax' => 0,
            'pipeline' => 0.0, 'bookings' => [], 'sources' => [], 'companies' => [],
        ];
        foreach (Segment::query()->orderBy('sort_order')->orderBy('name')->get() as $i => $s) {
            $segments[$s->id] = $blank($s->name, $i);
        }
        $segments[0] = $blank(self::NO_SEGMENT, 999);

        $rooms = BookingRoom::query()
            ->with(['booking.sales', 'roomType'])
            ->where(fn ($q) => DateRange::stayOverlaps($q, $from, $to))
            ->whereHas('booking', fn ($q) => $q->where('status', '!=', BookingStatus::Cancel->value))
            ->get();

        foreach ($rooms as $row) {
            $key = $row->booking->segment_id && isset($segments[$row->booking->segment_id]) ? $row->booking->segment_id : 0;
            $value = $row->revenueBetween($from, $to) * $factor;
            if ($value <= 0) {
                continue;
            }
            $person = &$this->person($people, $row->booking);
            if ($row->booking->status !== BookingStatus::Confirm) {
                $segments[$key]['pipeline'] += $value;
                $person['pipeline'] += $value;
                unset($person);

                continue;
            }
            $nights = $row->roomNightsBetween($from, $to);
            $person['room_revenue'] += $value;
            $person['room_nights'] += $nights;
            $person['bookings'][$row->booking_id] = true;
            unset($person);
            $matrix[$row->booking->sales_id][$key] = ($matrix[$row->booking->sales_id][$key] ?? 0) + $value;
            $seg = &$segments[$key];
            $seg['room_revenue'] += $value;
            $seg['room_nights'] += $nights;
            $seg['bookings'][$row->booking_id] = true;
            $this->addSource($seg, 'Room', $row->roomType?->name ?? 'Tipe kamar lain', $value, $nights);
            $seg['companies'][$row->booking->company_name] = ($seg['companies'][$row->booking->company_name] ?? 0) + $value;
            unset($seg);
        }

        $events = BookingEvent::query()
            ->with(['booking.sales', 'functionType'])
            ->where(fn ($q) => DateRange::within($q, 'event_date', $from, $to))
            ->whereHas('booking', fn ($q) => $q->where('status', '!=', BookingStatus::Cancel->value))
            ->get();

        foreach ($events as $event) {
            $key = $event->booking->segment_id && isset($segments[$event->booking->segment_id]) ? $event->booking->segment_id : 0;
            $value = (float) $event->revenue * $factor;
            if ($value <= 0) {
                continue; // acara tanpa nilai (mis. room rental belum diisi) tidak dihitung
            }
            $person = &$this->person($people, $event->booking);
            if ($event->booking->status !== BookingStatus::Confirm) {
                $segments[$key]['pipeline'] += $value;
                $person['pipeline'] += $value;
                unset($person);

                continue;
            }
            $person['banquet_revenue'] += $value;
            $person['pax'] += (int) $event->pax;
            $person['bookings'][$event->booking_id] = true;
            unset($person);
            $matrix[$event->booking->sales_id][$key] = ($matrix[$event->booking->sales_id][$key] ?? 0) + $value;
            $seg = &$segments[$key];
            $seg['banquet_revenue'] += $value;
            $seg['pax'] += (int) $event->pax;
            $seg['bookings'][$event->booking_id] = true;
            $this->addSource($seg, 'Banquet', $event->functionType?->name ?? 'Function lain', $value, (int) $event->pax);
            $seg['companies'][$event->booking->company_name] = ($seg['companies'][$event->booking->company_name] ?? 0) + $value;
            unset($seg);
        }

        $grand = 0.0;
        foreach ($segments as $id => $seg) {
            $segments[$id]['total'] = $seg['room_revenue'] + $seg['banquet_revenue'];
            $grand += $segments[$id]['total'];
        }

        $rows = [];
        foreach ($segments as $id => $seg) {
            // Semua segment master tetap tampil (walau nol); "Tanpa segment" hanya bila ada isinya.
            if ($id === 0 && $seg['total'] <= 0 && $seg['pipeline'] <= 0) {
                continue;
            }
            $sources = array_values($seg['sources']);
            usort($sources, fn ($a, $b) => $b['revenue'] <=> $a['revenue']);
            foreach ($sources as &$src) {
                $src['share'] = $seg['total'] > 0 ? $src['revenue'] / $seg['total'] : 0;
            }
            unset($src);
            arsort($seg['companies']);

            $rows[] = [
                'id' => $id,
                'name' => $seg['name'],
                'bookings' => count($seg['bookings']),
                'room_nights' => $seg['room_nights'],
                'room_revenue' => $seg['room_revenue'],
                'banquet_revenue' => $seg['banquet_revenue'],
                'pax' => $seg['pax'],
                'total' => $seg['total'],
                'share' => $grand > 0 ? $seg['total'] / $grand : 0,
                'room_share' => $seg['total'] > 0 ? $seg['room_revenue'] / $seg['total'] : 0,
                'arr' => $seg['room_nights'] > 0 ? $seg['room_revenue'] / $seg['room_nights'] : 0,
                'pipeline' => $seg['pipeline'],
                'sources' => $sources,
                'top_companies' => array_slice($seg['companies'], 0, 5, true),
            ];
        }
        usort($rows, fn ($a, $b) => [$b['total'], $b['pipeline']] <=> [$a['total'], $a['pipeline']]);

        $sum = fn (string $k) => array_sum(array_column($rows, $k));
        $total = [
            'bookings' => $sum('bookings'), 'room_nights' => $sum('room_nights'), 'room_revenue' => $sum('room_revenue'),
            'banquet_revenue' => $sum('banquet_revenue'), 'pax' => $sum('pax'), 'total' => $grand, 'pipeline' => $sum('pipeline'),
        ];
        $total['arr'] = $total['room_nights'] > 0 ? $total['room_revenue'] / $total['room_nights'] : 0;

        // Sales Performance
        $sales = [];
        foreach ($people as $id => $p) {
            $p['total'] = $p['room_revenue'] + $p['banquet_revenue'];
            $p['bookings'] = count($p['bookings']);
            $p['share'] = $grand > 0 ? $p['total'] / $grand : 0;
            $p['by_segment'] = $matrix[$id] ?? [];
            $sales[] = $p;
        }
        usort($sales, fn ($a, $b) => [$b['total'], $b['pipeline']] <=> [$a['total'], $a['pipeline']]);
        $matrixSegments = array_values(array_filter($rows, fn ($s) => $s['total'] > 0));

        return [
            'from' => $from, 'to' => $to, 'basis' => $basis,
            'segments' => $rows, 'total' => $total,
            'sales' => $sales, 'matrix_segments' => array_map(fn ($s) => ['id' => $s['id'], 'name' => $s['name']], $matrixSegments),
        ];
    }

    private function &person(array &$people, $booking): array
    {
        $id = (int) $booking->sales_id;
        $people[$id] ??= [
            'id' => $id, 'name' => $booking->sales?->name ?? '-',
            'bookings' => [], 'room_revenue' => 0.0, 'room_nights' => 0, 'banquet_revenue' => 0.0, 'pax' => 0, 'pipeline' => 0.0,
        ];

        return $people[$id];
    }

    private function addSource(array &$seg, string $type, string $name, float $revenue, int $qty): void
    {
        $key = $type.'|'.$name;
        $seg['sources'][$key] ??= ['type' => $type, 'name' => $name, 'revenue' => 0.0, 'qty' => 0];
        $seg['sources'][$key]['revenue'] += $revenue;
        $seg['sources'][$key]['qty'] += $qty;
    }
}
