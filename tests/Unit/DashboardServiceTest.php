<?php

namespace Tests\Unit;

use App\Enums\Role;
use App\Models\Booking;
use App\Models\DailyRoomRevenue;
use App\Models\RoomType;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_room_revenue_menjumlahkan_forecast_revenue_room_dan_booking_confirm(): void
    {
        config(['app.tax_service_rate' => 0]); // logika room saja; basis nett/gross diuji terpisah
        $this->seedMaster();
        $sales = $this->user(Role::Sales);
        $type = RoomType::first();

        // Forecast Revenue Room diisi Manager, termasuk tanggal yang akan datang (sudah di luar booking aplikasi).
        DailyRoomRevenue::create(['business_date' => '2026-12-10', 'rooms_available' => 190, 'rooms_sold' => 100, 'room_revenue' => 50000000]);
        DailyRoomRevenue::create(['business_date' => '2026-12-28', 'rooms_available' => 190, 'rooms_sold' => 20, 'room_revenue' => 10000000]);

        // Booking 9–12 Des (malam 9, 10, 11): semua malam dihitung, DIJUMLAHKAN dengan input Manager.
        $b = Booking::create(['company_name' => 'A', 'sales_id' => $sales->id, 'status' => 'confirm']);
        $b->rooms()->create(['room_type_id' => $type->id, 'check_in' => '2026-12-09', 'check_out' => '2026-12-12', 'rooms' => 2, 'rate' => 500000]);

        // Booking melewati akhir bulan: 31 Des → 2 Jan, hanya 1 malam masuk Desember.
        $c = Booking::create(['company_name' => 'B', 'sales_id' => $sales->id, 'status' => 'confirm']);
        $c->rooms()->create(['room_type_id' => $type->id, 'check_in' => '2026-12-31', 'check_out' => '2027-01-02', 'rooms' => 1, 'rate' => 700000]);

        // Tentative masuk pipeline, bukan total.
        $d = Booking::create(['company_name' => 'C', 'sales_id' => $sales->id, 'status' => 'tentative']);
        $d->rooms()->create(['room_type_id' => $type->id, 'check_in' => '2026-12-20', 'check_out' => '2026-12-21', 'rooms' => 1, 'rate' => 900000]);

        $s = app(DashboardService::class)->month(2026, 12);

        $this->assertEquals(60000000, $s['room_actual']);
        $this->assertEquals(2 * 3 * 500000 + 700000, $s['room_forecast']);
        $this->assertEquals(900000, $s['room_pipeline']);
        $this->assertEquals(60000000 + 3700000, $s['kpis'][1]['value']);
        $this->assertEquals(2103618400, $s['kpis'][1]['budget']);
    }
}
