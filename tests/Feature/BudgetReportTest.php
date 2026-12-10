<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Booking;
use App\Models\Budget;
use App\Models\DailyRoomRevenue;
use App\Models\MeetingRoom;
use App\Models\RoomType;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedMaster();
        Budget::query()->delete();
    }

    private function confirmedBooking(string $status = 'confirm'): void
    {
        $sales = $this->user(Role::Sales);
        $booking = Booking::create(['company_name' => 'PT Uji', 'status' => $status, 'sales_id' => $sales->id]);
        // 2 kamar x 2 malam (11 & 12 Mar) x 500.000
        $booking->rooms()->create(['room_type_id' => RoomType::first()->id, 'check_in' => '2026-03-11', 'check_out' => '2026-03-13', 'rooms' => 2, 'rate' => 500000]);
        $event = $booking->events()->create(['event_date' => '2026-03-12', 'start_time' => '08:00', 'end_time' => '12:00', 'pax' => 100, 'package_rate' => 150000]);
        $event->meetingRooms()->sync([MeetingRoom::first()->id]);
    }

    public function test_laporan_memisah_room_banquet_dan_menghitung_variance(): void
    {
        config(['app.tax_service_rate' => 0]);
        Budget::create(['year' => 2026, 'month' => 3, 'room_revenue' => 10000000, 'banquet_revenue' => 20000000]);
        DailyRoomRevenue::create(['business_date' => '2026-03-10', 'rooms_available' => 190, 'rooms_sold' => 50, 'room_revenue' => 3000000]);
        $this->confirmedBooking();
        $this->confirmedBooking('tentative');

        $r = app(DashboardService::class)->budgetReport(2026);
        $mar = $r['months'][3];

        $this->assertEquals(3000000, $mar['room_actual']);
        $this->assertEquals(2000000, $mar['room_forecast']);   // malam 11 & 12 setelah VHP 10 Mar
        $this->assertEquals(5000000, $mar['room_total']);
        $this->assertEquals(-5000000, $mar['room_var']);
        $this->assertEqualsWithDelta(0.5, $mar['room_pct'], 0.0001);
        $this->assertEquals(15000000, $mar['banquet']);        // 100 pax x 150.000
        $this->assertEqualsWithDelta(0.75, $mar['banquet_pct'], 0.0001);
        $this->assertEquals(2000000 + 15000000, $mar['pipeline']); // booking tentative
        $this->assertNull($r['months'][4]['total_pct']);          // tanpa budget
        $this->assertEquals(20000000, $r['total']['total']);
        $this->assertEquals(30000000, $r['total']['budget_total']);
    }

    public function test_semua_role_bisa_lihat_laporan_dan_export(): void
    {
        $viewer = $this->user(Role::Viewer);
        $this->actingAs($viewer)->get(route('budget.index', ['year' => 2026]))->assertOk()->assertSee('Forecast vs Budget 2026');
        $this->actingAs($viewer)->get(route('budget.export', ['year' => 2026]))->assertOk()->assertDownload('forecast-vs-budget-2026-nett.xlsx');
        $this->actingAs($viewer)->get(route('budget.edit', 2026))->assertForbidden();
    }

    public function test_manager_input_budget_setahun_sekaligus(): void
    {
        $manager = $this->user(Role::Manager);
        Budget::create(['year' => 2026, 'month' => 2, 'room_revenue' => 1, 'banquet_revenue' => 1]);

        $this->actingAs($manager)->get(route('budget.edit', 2026))->assertOk();
        $this->actingAs($manager)->put(route('budget.update', 2026), ['budget' => [
            1 => ['room_revenue' => '2.103.618.400', 'banquet_revenue' => '666.100.000', 'outlet_revenue' => '', 'other_revenue' => ''],
            2 => ['room_revenue' => '', 'banquet_revenue' => '', 'outlet_revenue' => '', 'other_revenue' => ''], // dikosongkan → dihapus
            12 => ['room_revenue' => 'Rp 1.500.000.000', 'banquet_revenue' => '0'],
        ]])->assertRedirect(route('budget.index', ['year' => 2026]));

        $this->assertEquals(2103618400, (float) Budget::where(['year' => 2026, 'month' => 1])->value('room_revenue'));
        $this->assertFalse(Budget::where(['year' => 2026, 'month' => 2])->exists());
        $this->assertEquals(1500000000, (float) Budget::where(['year' => 2026, 'month' => 12])->value('room_revenue'));
        $this->assertSame(2, Budget::where('year', 2026)->count());
    }

    public function test_input_budget_menolak_teks_dan_sales_tidak_boleh(): void
    {
        $this->actingAs($this->user(Role::Manager))->put(route('budget.update', 2026), ['budget' => [1 => ['room_revenue' => 'satu juta']]])
            ->assertSessionHasErrors();
        $this->actingAs($this->user(Role::Sales))->put(route('budget.update', 2026), ['budget' => [1 => ['room_revenue' => '1.000']]])
            ->assertForbidden();
    }
}
