<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\MeetingRoom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterAndPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedMaster();
    }

    public function test_admin_manages_meeting_rooms_and_changes_are_logged(): void
    {
        $admin = $this->user(Role::Admin);

        $this->actingAs($admin)->post(route('master.store', 'meeting-rooms'), [
            'name' => 'Ruang Baru', 'capacity_classroom' => 40, 'is_active' => '1',
        ])->assertSessionHasNoErrors();
        $room = MeetingRoom::where('name', 'Ruang Baru')->firstOrFail();

        $this->actingAs($admin)->put(route('master.update', ['meeting-rooms', $room->id]), [
            'name' => 'Ruang Baru', 'capacity_classroom' => 50, 'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame(50, $room->fresh()->capacity_classroom);
        $this->assertTrue(ActivityLog::where('subject_type', 'MeetingRoom')->where('action', 'updated')->exists());
    }

    public function test_budget_money_input_is_parsed_and_unique_per_month(): void
    {
        $admin = $this->user(Role::Admin);
        $this->actingAs($admin)->post(route('master.store', 'budgets'), [
            'year' => 2027, 'month' => 1, 'room_revenue' => '2.000.000.000', 'banquet_revenue' => '500.000.000',
        ])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('master.store', 'budgets'), [
            'year' => 2027, 'month' => 1, 'room_revenue' => '1', 'banquet_revenue' => '1',
        ])->assertSessionHasErrors('month');
    }

    public function test_manager_kelola_master_tapi_tidak_bisa_kelola_pengguna(): void
    {
        $manager = $this->user(Role::Manager);
        $this->actingAs($manager)->get(route('master.index'))->assertOk();
        $this->actingAs($manager)->post(route('master.store', 'segments'), ['name' => 'MICE', 'is_active' => '1'])->assertSessionHasNoErrors();

        $this->actingAs($manager)->get(route('users.index'))->assertForbidden();
        $this->actingAs($manager)->post(route('users.store'), ['name' => 'Baru', 'role' => 'sales', 'pin' => '12345'])->assertForbidden();
        $this->actingAs($manager)->put(route('users.update', $manager), ['name' => $manager->name, 'role' => 'admin', 'pin' => '99999'])->assertForbidden();
        $this->assertSame(Role::Manager, $manager->fresh()->role);
    }

    public function test_sales_dan_viewer_tidak_bisa_buka_master(): void
    {
        $this->actingAs($this->user(Role::Sales))->get(route('master.index'))->assertForbidden();
        $this->actingAs($this->user(Role::Viewer))->get(route('master.index'))->assertForbidden();
    }

    public function test_admin_creates_user_with_five_digit_pin(): void
    {
        $admin = $this->user(Role::Admin);
        $this->actingAs($admin)->post(route('users.store'), ['name' => 'Retno', 'role' => 'sales', 'pin' => '1234'])->assertSessionHasErrors('pin');
        $this->actingAs($admin)->post(route('users.store'), ['name' => 'Retno', 'role' => 'sales', 'pin' => '12345'])->assertSessionHasNoErrors();
    }

    public function test_all_pages_render_for_admin(): void
    {
        $admin = $this->user(Role::Admin);
        foreach ([
            route('dashboard'), route('dashboard', ['period' => '2026-12', 'from' => '2026-12-07', 'to' => '2026-12-13']),
            route('bookings.index'), route('bookings.create'), route('availability.index'),
            route('revenue.index'), route('reports.index'), route('master.index'), route('master.index', 'budgets'),
            route('users.index'), route('share-links.index'), route('logs.index'), route('profile.pin'),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_excel_exports_download(): void
    {
        $admin = $this->user(Role::Admin);
        $this->actingAs($admin)->get(route('reports.bookings', ['period' => '2026-12']))->assertOk()->assertDownload('forecast-2026-12.xlsx');
        $this->actingAs($admin)->get(route('reports.revenue', ['period' => '2026-12']))->assertOk();
    }
}
