<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Budget;
use App\Models\DailyRoomRevenue;
use App\Models\MeetingRoom;
use App\Models\RoomType;
use App\Models\Setting;
use App\Services\DashboardService;
use App\Support\Period;
use App\Support\RevenueBasis;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class DateRangeBasisAndQuickStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedMaster();
        Budget::query()->delete(); // tiap tes mengisi budget sendiri
    }

    private function booking(string $status, array $attrs = [], array $room = [], array $event = []): Booking
    {
        $b = Booking::create($attrs + ['company_name' => 'PT Uji', 'status' => $status, 'sales_id' => $attrs['sales_id'] ?? $this->user()->id]);
        if ($room) {
            $b->rooms()->create(['room_type_id' => RoomType::first()->id, 'check_in' => $room[0], 'check_out' => $room[1], 'rooms' => 1, 'rate' => $room[2]]);
        }
        if ($event) {
            $e = $b->events()->create(['event_date' => $event[0], 'start_time' => '08:00', 'end_time' => '12:00', 'pax' => 10, 'package_rate' => $event[1]]);
            $e->meetingRooms()->sync([$event[2] ?? MeetingRoom::first()->id]);
        }

        return $b;
    }

    public function test_period_parsing_dan_label(): void
    {
        $p = Period::fromRequest(Request::create('/', 'GET', ['from' => '2026-12-20', 'to' => '2026-12-05']));
        $this->assertSame(['2026-12-05', '2026-12-20'], [$p->from->toDateString(), $p->to->toDateString()]); // tertukar → dibalik
        $this->assertSame('5–20 Desember 2026', $p->label());

        $legacy = Period::fromRequest(Request::create('/', 'GET', ['period' => '2026-02']));
        $this->assertTrue($legacy->isFullMonth());
        $this->assertSame('2026-02', $legacy->slug());

        $bad = Period::fromRequest(Request::create('/', 'GET', ['from' => '2026-02-31', 'to' => 'x']));
        $this->assertTrue($bad->equals(Period::thisMonth()));

        $long = Period::fromRequest(Request::create('/', 'GET', ['from' => '2020-01-01', 'to' => '2026-01-01']));
        $this->assertSame(Period::MAX_DAYS + 1, $long->days());
        $this->assertCount(2, (new Period(CarbonImmutable::parse('2026-12-20'), CarbonImmutable::parse('2027-01-10')))->months());
    }

    public function test_dashboard_rentang_tanggal_budget_dijumlah_dan_kekurangan(): void
    {
        config(['app.tax_service_rate' => 0]);
        Budget::create(['year' => 2026, 'month' => 12, 'room_revenue' => 10000000, 'banquet_revenue' => 20000000]);
        Budget::create(['year' => 2027, 'month' => 1, 'room_revenue' => 5000000, 'banquet_revenue' => 5000000]);
        $this->booking('confirm', event: ['2026-12-05', 100000]);  // di luar rentang
        $this->booking('confirm', event: ['2026-12-22', 500000]);  // 10 pax x 500rb = 5jt
        $this->booking('confirm', event: ['2027-01-08', 300000]);  // 3jt

        $s = app(DashboardService::class)->summary(new Period(CarbonImmutable::parse('2026-12-20'), CarbonImmutable::parse('2027-01-10')));

        $this->assertEquals(8000000, $s['banquet_confirm']);
        $this->assertEquals(25000000, $s['kpis'][2]['budget']);           // banquet Des + Jan
        $this->assertEquals(17000000, $s['kpis'][2]['gap']);              // masih kurang
        $this->assertEqualsWithDelta(0.68, $s['kpis'][2]['gap_ratio'], 0.0001);
        $this->assertSame(2, $s['months_in_range']);

        // Rentang di dalam satu bulan: budget tetap budget bulan itu penuh.
        $one = app(DashboardService::class)->summary(new Period(CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2026-12-10')));
        $this->assertEquals(1000000, $one['banquet_confirm']);
        $this->assertEquals(20000000, $one['kpis'][2]['budget']);
    }

    public function test_target_prorata_dan_proyeksi_bulan(): void
    {
        config(['app.tax_service_rate' => 0]);
        Budget::create(['year' => 2026, 'month' => 12, 'room_revenue' => 0, 'banquet_revenue' => 31000000]); // 1 jt per hari
        $this->booking('confirm', event: ['2026-12-05', 400000]);  // 4 jt, sebelum periode
        $this->booking('confirm', event: ['2026-12-20', 1000000]); // 10 jt, di periode

        $s = app(DashboardService::class)->summary(new Period(CarbonImmutable::parse('2026-12-10'), CarbonImmutable::parse('2026-12-31')));
        $k = $s['kpis'][2];

        $this->assertFalse($s['is_full_months']);
        $this->assertEquals(10000000, $k['value']);
        $this->assertEquals(31000000, $k['budget']);                       // budget penuh
        $this->assertEqualsWithDelta(22000000, $k['budget_prorata'], 0.01); // 22 dari 31 hari
        $this->assertEqualsWithDelta(12000000, $k['gap_prorata'], 0.01);
        $this->assertEqualsWithDelta(10 / 22, $k['ratio_prorata'], 0.0001);
        $this->assertEquals(14000000, $k['projection']);                   // 1–31 Des
        $this->assertEqualsWithDelta(14 / 31, $k['projection_ratio'], 0.0001);
        $this->assertEquals(17000000, $k['remaining']);

        // Lintas bulan: prorata per bulan sesuai hari masing-masing
        Budget::create(['year' => 2027, 'month' => 1, 'room_revenue' => 0, 'banquet_revenue' => 62000000]); // 2 jt per hari
        $x = app(DashboardService::class)->summary(new Period(CarbonImmutable::parse('2026-12-30'), CarbonImmutable::parse('2027-01-02')));
        $this->assertEqualsWithDelta(2 * 1000000 + 2 * 2000000, $x['kpis'][2]['budget_prorata'], 0.01);
        $this->assertEquals(93000000, $x['kpis'][2]['budget']);

        // Bulan penuh: target = budget penuh, proyeksi = nilai itu sendiri
        $full = app(DashboardService::class)->summary(Period::month(2026, 12));
        $this->assertTrue($full['is_full_months']);
        $this->assertEquals($full['kpis'][2]['budget'], $full['kpis'][2]['budget_prorata']);
        $this->assertEquals(14000000, $full['kpis'][2]['projection']);

        $this->actingAs($this->user(Role::Admin))->get(route('dashboard', ['start' => '2026-12-10', 'end' => '2026-12-31']))
            ->assertOk()->assertSee('Target periode (22/31 hari)')->assertSee('Proyeksi Des 2026')->assertSee('Sisa yang harus dikejar');
    }

    public function test_basis_nett_dan_gross(): void
    {
        DailyRoomRevenue::create(['business_date' => '2026-12-01', 'rooms_available' => 100, 'rooms_sold' => 10, 'room_revenue' => 1000000]);
        Budget::create(['year' => 2026, 'month' => 12, 'room_revenue' => 2000000, 'banquet_revenue' => 0]);
        $this->booking('confirm', room: ['2026-12-05', '2026-12-06', 1210000]);
        $svc = app(DashboardService::class);
        $period = Period::month(2026, 12);

        $nett = $svc->summary($period, RevenueBasis::NETT);
        $this->assertEquals(1000000, $nett['room_actual']);                       // VHP sudah nett
        $this->assertEqualsWithDelta(1000000, $nett['room_forecast'], 0.01);      // 1.210.000 / 1,21
        $this->assertEquals(2000000, $nett['kpis'][1]['budget']);

        $gross = $svc->summary($period, RevenueBasis::GROSS);
        $this->assertEqualsWithDelta(1210000, $gross['room_actual'], 0.01);
        $this->assertEquals(1210000, $gross['room_forecast']);
        $this->assertEqualsWithDelta(2420000, $gross['kpis'][1]['budget'], 0.01);
        $this->assertEqualsWithDelta($nett['kpis'][1]['ratio'], $gross['kpis'][1]['ratio'], 0.0001); // pencapaian sama
    }

    public function test_halaman_memakai_filter_tanggal_dan_basis_diingat(): void
    {
        $admin = $this->user(Role::Admin);
        Budget::create(['year' => 2026, 'month' => 12, 'room_revenue' => 1000000, 'banquet_revenue' => 1000000]);
        $this->booking('confirm', ['company_name' => 'PT Dalam'], event: ['2026-12-15', 100000]);
        $this->booking('confirm', ['company_name' => 'PT Luar'], event: ['2026-11-15', 100000]);

        $this->actingAs($admin)->get(route('dashboard', ['start' => '2026-12-10', 'end' => '2026-12-20', 'basis' => 'gross']))
            ->assertOk()->assertSee('10–20 Desember 2026')->assertSee('Gross (termasuk tax &amp; service 21%)', false)->assertSee('Target periode (11/31 hari)');
        $this->actingAs($admin)->get(route('segments.index'))->assertOk()->assertSee('Gross (termasuk'); // diingat di session

        $this->actingAs($admin)->get(route('bookings.index', ['from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertOk()->assertSee('PT Dalam')->assertDontSee('PT Luar');
        $this->actingAs($admin)->get(route('revenue.index', ['from' => '2026-12-01', 'to' => '2026-12-31']))->assertOk()->assertSee('Desember 2026');
        $this->actingAs($admin)->get(route('logs.index', ['from' => '2026-01-01', 'to' => '2026-12-31']))->assertOk();
        $this->actingAs($admin)->get(route('reports.index'))->assertOk()->assertSee('Kontak PIC');
        $this->actingAs($admin)->get(route('reports.bookings', ['from' => '2026-12-01', 'to' => '2026-12-15']))
            ->assertOk()->assertDownload('forecast-2026-12-01_2026-12-15.xlsx');
    }

    public function test_ganti_status_cepat(): void
    {
        $sales = $this->user(Role::Sales);
        $room = MeetingRoom::where('name', 'Pakis 1')->first();
        $b = $this->booking('inquiry', ['sales_id' => $sales->id, 'company_name' => 'PT Cepat'], event: ['2026-12-15', 100000, $room->id]);

        $this->actingAs($sales)->from(route('bookings.index'))->patch(route('bookings.status', $b), ['status' => 'confirm'])
            ->assertRedirect(route('bookings.index'))->assertSessionHas('status');
        $this->assertSame(BookingStatus::Confirm, $b->fresh()->status);

        // Booking lain di ruang & jam sama tidak bisa dijadikan confirm (bentrok)
        $other = $this->booking('inquiry', ['sales_id' => $sales->id, 'company_name' => 'PT Bentrok'], event: ['2026-12-15', 100000, $room->id]);
        $this->actingAs($sales)->patch(route('bookings.status', $other), ['status' => 'tentative'])->assertSessionHasErrors('status');
        $this->assertSame(BookingStatus::Inquiry, $other->fresh()->status);

        // Cancel wajib alasan
        $this->actingAs($sales)->patch(route('bookings.status', $b), ['status' => 'cancel'])->assertSessionHasErrors('cancel_reason');
        $this->actingAs($sales)->patch(route('bookings.status', $b), ['status' => 'cancel', 'cancel_reason' => 'Budget klien dipotong']);
        $this->assertSame('Budget klien dipotong', $b->fresh()->cancel_reason);
        $this->actingAs($sales)->patch(route('bookings.status', $b), ['status' => 'confirm'])->assertSessionHasErrors('status');

        // Sales lain & viewer tidak boleh
        $this->actingAs($this->user(Role::Sales))->patch(route('bookings.status', $other), ['status' => 'lead'])->assertForbidden();
        $this->actingAs($this->user(Role::Viewer))->patch(route('bookings.status', $other), ['status' => 'lead'])->assertForbidden();
        $this->actingAs($sales)->patch(route('bookings.status', $other), ['status' => 'ngawur'])->assertSessionHasErrors('status');

        $this->actingAs($sales)->get(route('bookings.index', ['from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertOk()->assertSee(route('bookings.edit', $other))->assertSee('Ganti status cepat');
    }

    public function test_report_kontak_pic(): void
    {
        $this->booking('confirm', ['company_name' => 'PT Maju', 'contact_name' => 'Budi', 'contact_phone' => '0812-3456'], event: ['2026-12-03', 100000]);
        $this->booking('tentative', ['company_name' => 'pt  maju', 'contact_name' => 'budi', 'contact_phone' => '08123456'], event: ['2026-12-20', 100000]);
        $this->booking('lead', ['company_name' => 'CV Lain', 'contact_name' => 'Sari', 'contact_phone' => '0811'], event: ['2026-11-20', 100000]);
        $viewer = $this->user(Role::Viewer);

        $this->actingAs($viewer)->get(route('reports.contacts', ['from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertOk()->assertSee('PT Maju')->assertSee('Budi')->assertSee('0812-3456')->assertDontSee('CV Lain')
            ->assertSee('1 kontak');
        $this->actingAs($viewer)->get(route('reports.contacts.export', ['from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertOk()->assertDownload('kontak-pic-2026-12.xlsx');
    }

    public function test_tema_global_hanya_admin_manager(): void
    {
        $manager = $this->user(Role::Manager);
        $this->actingAs($manager)->get(route('dashboard'))->assertSee('data-theme="glass"', false)->assertSee('Berlaku untuk semua pengguna');

        $this->actingAs($manager)->put(route('theme.update'), ['theme' => 'glass-solid'])->assertSessionHas('status');
        $this->assertSame('glass-solid', Setting::theme());
        $this->assertTrue(ActivityLog::where('action', 'theme')->exists());

        $sales = $this->user(Role::Sales);
        $this->actingAs($sales)->get(route('dashboard'))->assertSee('data-theme="glass-solid"', false)->assertDontSee('Berlaku untuk semua pengguna');
        $this->actingAs($sales)->put(route('theme.update'), ['theme' => 'classic'])->assertForbidden();
        $this->actingAs($manager)->put(route('theme.update'), ['theme' => 'neon'])->assertSessionHasErrors('theme');
        auth()->logout();
        $this->get(route('login'))->assertOk()->assertSee('data-theme="glass-solid"', false);
        $this->actingAs($manager)->put(route('theme.update'), ['theme' => 'glass-navy'])->assertSessionHas('status');
        $this->actingAs($sales)->get(route('dashboard'))->assertSee('data-theme="glass-navy"', false);
    }
}
