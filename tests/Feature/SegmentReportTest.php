<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Booking;
use App\Models\FunctionType;
use App\Models\MeetingRoom;
use App\Models\RoomType;
use App\Models\Segment;
use App\Services\SegmentReportService;
use App\Support\RevenueBasis;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SegmentReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedMaster();
    }

    private function booking(?string $segment, string $status, array $rooms = [], array $events = []): void
    {
        $b = Booking::create([
            'company_name' => 'PT '.($segment ?? 'Umum').' '.uniqid(), 'status' => $status, 'sales_id' => $this->user()->id,
            'segment_id' => $segment ? Segment::where('name', $segment)->value('id') : null,
        ]);
        foreach ($rooms as [$type, $in, $out, $qty, $rate]) {
            $b->rooms()->create(['room_type_id' => RoomType::where('name', $type)->value('id'), 'check_in' => $in, 'check_out' => $out, 'rooms' => $qty, 'rate' => $rate]);
        }
        foreach ($events as [$function, $date, $pax, $rate]) {
            $e = $b->events()->create(['event_date' => $date, 'start_time' => '08:00', 'end_time' => '12:00', 'pax' => $pax, 'package_rate' => $rate,
                'function_type_id' => FunctionType::where('name', $function)->value('id')]);
            $e->meetingRooms()->sync([MeetingRoom::first()->id]);
        }
    }

    public function test_pendapatan_dirinci_per_segment_dan_sumber(): void
    {
        // Government: kamar Deluxe 2 x 2 malam x 500rb (Mar) + Fullday 100 pax x 200rb
        $this->booking('Government', 'confirm', [['Deluxe', '2026-03-10', '2026-03-12', 2, 500000]], [['Fullday Meeting', '2026-03-11', 100, 200000]]);
        // Government: menginap melewati akhir bulan, hanya malam 31 Mar yang masuk
        $this->booking('Government', 'confirm', [['Premiere', '2026-03-31', '2026-04-02', 1, 800000]]);
        // Corporate: tentative → pipeline saja
        $this->booking('Corporate', 'tentative', [], [['Seminar', '2026-03-20', 50, 150000]]);
        // Tanpa segment, confirm
        $this->booking(null, 'confirm', [], [['Lunch Package', '2026-03-05', 20, 100000]]);
        // Cancel tidak dihitung
        $this->booking('Corporate', 'cancel', [], [['Seminar', '2026-03-21', 500, 500000]]);

        $r = app(SegmentReportService::class)->report(CarbonImmutable::parse('2026-03-01'), CarbonImmutable::parse('2026-03-31'), RevenueBasis::GROSS);
        $by = collect($r['segments'])->keyBy('name');

        $gov = $by['Government'];
        $this->assertEquals(2000000 + 800000, $gov['room_revenue']);
        $this->assertSame(5, $gov['room_nights']);
        $this->assertEquals(20000000, $gov['banquet_revenue']);
        $this->assertEquals(22800000, $gov['total']);
        $this->assertSame(2, $gov['bookings']);
        $this->assertSame(['Banquet', 'Fullday Meeting'], [$gov['sources'][0]['type'], $gov['sources'][0]['name']]);
        $this->assertEqualsCanonicalizing(['Fullday Meeting', 'Deluxe', 'Premiere'], array_column($gov['sources'], 'name'));

        $this->assertEquals(0, $by['Corporate']['total']);
        $this->assertEquals(7500000, $by['Corporate']['pipeline']);
        $this->assertEquals(2000000, $by[SegmentReportService::NO_SEGMENT]['total']);
        $this->assertEquals(24800000, $r['total']['total']);
        $this->assertEqualsWithDelta(22800000 / 24800000, $gov['share'], 0.0001);
        $this->assertSame('Government', $r['segments'][0]['name']); // urut dari terbesar
        $this->assertTrue($by->has('Travel Agent'));                 // segment kosong tetap tampil

        // Sales Performance: total per sales = total segment, pipeline ikut terbawa
        $this->assertEquals(24800000, array_sum(array_column($r['sales'], 'total')));
        $this->assertEquals(7500000, array_sum(array_column($r['sales'], 'pipeline')));
        $govId = Segment::where('name', 'Government')->value('id');
        $this->assertEquals(22800000, array_sum(array_map(fn ($p) => $p['by_segment'][$govId] ?? 0, $r['sales'])));
        $this->assertSame($r['sales'][0]['total'], max(array_column($r['sales'], 'total'))); // urut dari terbesar

        // Basis nett: nilai booking dibagi 1,21
        $nett = app(SegmentReportService::class)->report(CarbonImmutable::parse('2026-03-01'), CarbonImmutable::parse('2026-03-31'));
        $this->assertEqualsWithDelta(24800000 / 1.21, $nett['total']['total'], 0.01);
    }

    public function test_halaman_dan_export_bisa_dibuka_semua_role(): void
    {
        $this->booking('Government', 'confirm', [['Deluxe', '2026-03-10', '2026-03-12', 2, 500000]]);
        $viewer = $this->user(Role::Viewer);

        $this->actingAs($viewer)->get(route('segments.index', ['from' => '2026-03-01', 'to' => '2026-03-31']))
            ->assertOk()->assertSee('Report by Segment')->assertSee('Government')->assertSee('Deluxe')->assertSee('Sales Performance');
        $this->actingAs($viewer)->get(route('segments.index', ['from' => 'salah', 'to' => '2020-01']))->assertOk();
        $this->actingAs($viewer)->get(route('segments.export', ['from' => '2026-01-01', 'to' => '2026-12-31']))
            ->assertOk()->assertDownload('report-segment-2026-01-01_2026-12-31-nett.xlsx');
    }
}
