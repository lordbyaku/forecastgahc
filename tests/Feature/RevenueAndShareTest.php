<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\DailyRoomRevenue;
use App\Models\ShareLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class RevenueAndShareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedMaster();
    }

    private function revenue(array $override = []): array
    {
        return array_merge([
            'business_date' => now()->subDay()->toDateString(),
            'rooms_available' => 190, 'rooms_sold' => 120, 'room_revenue' => '65.000.000', 'lock' => '1',
        ], $override);
    }

    public function test_manager_inputs_vhp_revenue_and_sales_cannot(): void
    {
        $this->actingAs($this->user(Role::Sales))->get(route('revenue.index'))->assertForbidden();

        $this->actingAs($this->user(Role::Manager))->post(route('revenue.store'), $this->revenue())->assertSessionHasNoErrors();
        $row = DailyRoomRevenue::firstOrFail();
        $this->assertEquals(65000000, (float) $row->room_revenue);
        $this->assertTrue($row->is_locked);
    }

    public function test_locked_date_harus_dibuka_dulu_sebelum_diubah(): void
    {
        $manager = $this->user(Role::Manager);
        $this->actingAs($manager)->post(route('revenue.store'), $this->revenue());

        // Terkunci: siapa pun harus membuka kunci dulu.
        $this->actingAs($this->user(Role::Admin))->post(route('revenue.store'), $this->revenue(['room_revenue' => '1']))->assertSessionHasErrors('business_date');

        $this->actingAs($manager)->post(route('revenue.lock', DailyRoomRevenue::first()))->assertRedirect();
        $this->assertFalse(DailyRoomRevenue::first()->is_locked);
        $this->actingAs($manager)->post(route('revenue.store'), $this->revenue(['room_revenue' => '70.000.000']))->assertSessionHasNoErrors();

        $this->assertEquals(70000000, (float) DailyRoomRevenue::first()->room_revenue);
    }

    public function test_rooms_sold_cannot_exceed_available_and_future_dates_rejected(): void
    {
        $manager = $this->user(Role::Manager);
        $this->actingAs($manager)->post(route('revenue.store'), $this->revenue(['rooms_sold' => 500]))->assertSessionHasErrors('rooms_sold');
        $this->actingAs($manager)->post(route('revenue.store'), $this->revenue(['business_date' => now()->addDay()->toDateString()]))->assertSessionHasErrors('business_date');
    }

    public function test_csv_import_preview_then_confirm(): void
    {
        $manager = $this->user(Role::Manager);
        $csv = "business_date,rooms_available,rooms_sold,room_revenue,complimentary,house_use\n"
            .now()->subDays(2)->toDateString().",190,100,50000000,1,0\n"
            ."bukan-tanggal,190,100,50000000,0,0\n";
        $file = UploadedFile::fake()->createWithContent('vhp.csv', $csv);

        $this->actingAs($manager)->post(route('revenue.import'), ['file' => $file])->assertSessionHas('vhp_preview');
        $this->assertSame(0, DailyRoomRevenue::count());

        $preview = session('vhp_preview');
        $this->withSession(['vhp_preview' => $preview])->actingAs($manager)->post(route('revenue.import.confirm'))->assertSessionHas('status');
        $this->assertSame(1, DailyRoomRevenue::count());
    }

    public function test_share_link_opens_without_login_and_can_be_revoked(): void
    {
        $admin = $this->user(Role::Admin);
        $this->actingAs($admin)->post(route('share-links.store'), [
            'label' => 'GM', 'show_dashboard' => '1', 'show_availability' => '1',
        ])->assertSessionHasNoErrors();
        $link = ShareLink::firstOrFail();
        $url = $link->url();

        auth()->logout();
        $this->get($url)->assertOk()->assertSee('Read only')->assertDontSee('Input Forecast');
        $this->assertSame(1, $link->fresh()->access_count);

        $this->actingAs($admin)->post(route('share-links.revoke', $link));
        auth()->logout();
        $this->get($url)->assertNotFound();
    }

    public function test_expired_or_unknown_share_link_is_404(): void
    {
        $link = ShareLink::generate(['label' => 'Lama', 'expires_at' => now()->subDay()]);
        $this->get($link->url())->assertNotFound();
        $this->get('/share/'.str_repeat('a', 40))->assertNotFound();
    }

    public function test_only_admin_or_manager_manage_share_links(): void
    {
        $this->actingAs($this->user(Role::Sales))->get(route('share-links.index'))->assertForbidden();
        $this->actingAs($this->user(Role::Viewer))->post(route('share-links.store'), ['label' => 'x'])->assertForbidden();
    }

    public function test_deploy_hook_requires_valid_key(): void
    {
        config(['app.deploy_hook_key' => str_repeat('k', 40)]);
        $this->postJson(route('deploy.hook'))->assertNotFound();
        $this->postJson(route('deploy.hook'), [], ['X-Deploy-Key' => 'salah'])->assertNotFound();

        config(['app.deploy_hook_key' => '']);
        $this->postJson(route('deploy.hook'), [], ['X-Deploy-Key' => ''])->assertNotFound();
    }
}
