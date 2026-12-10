<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\MeetingRoom;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DeployAndSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_tidak_membuat_admin_tanpa_pin(): void
    {
        config(['app.seed_admin_pin' => '']);
        $this->seed(DatabaseSeeder::class);

        $this->assertFalse(User::where('role', Role::Admin)->exists());
    }

    public function test_seeder_membuat_admin_dengan_pin_dari_config(): void
    {
        config(['app.seed_admin_pin' => '54321']);
        $this->seed(DatabaseSeeder::class);

        $this->post('/login', ['name' => 'admin', 'pin' => '54321'])->assertRedirect('/');
    }

    public function test_seed_ulang_tidak_memunculkan_master_yang_dihapus(): void
    {
        config(['app.seed_admin_pin' => '54321']);
        $this->seed(DatabaseSeeder::class);
        MeetingRoom::where('name', 'Jati')->delete();
        MeetingRoom::where('name', 'Cemara')->update(['name' => 'Cemara Room']);

        $this->seed(DatabaseSeeder::class); // deploy berikutnya

        $this->assertFalse(MeetingRoom::where('name', 'Jati')->exists());
        $this->assertFalse(MeetingRoom::where('name', 'Cemara')->exists());
    }

    public function test_deploy_hook_menolak_tanpa_kunci_dan_jalan_dengan_kunci(): void
    {
        config(['app.deploy_hook_key' => str_repeat('k', 40), 'app.seed_admin_pin' => '']);

        $this->post('/deploy/hook')->assertNotFound();
        $this->post('/deploy/hook', [], ['X-Deploy-Key' => 'salah'])->assertNotFound();

        $this->post('/deploy/hook', [], ['X-Deploy-Key' => str_repeat('k', 40)])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('output.db:seed', fn ($v) => str_contains($v, 'belum ada admin'));
    }

    public function test_deploy_hook_jalan_walau_tabel_sessions_belum_ada(): void
    {
        // Deploy pertama di server: SESSION_DRIVER = database, tabel sessions belum dibuat.
        config([
            'app.deploy_hook_key' => str_repeat('k', 40),
            'app.seed_admin_pin' => '',
            'session.driver' => 'database',
            'cache.default' => 'database',
        ]);
        Schema::dropIfExists('sessions');

        // Tanpa middleware apa pun (sesi, cookie, CSRF, throttle yang memakai cache database).
        $this->assertSame([], app('router')->getRoutes()->getByName('deploy.hook')->gatherMiddleware());

        $this->post('/deploy/hook', [], ['X-Deploy-Key' => str_repeat('k', 40)])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertCookieMissing(config('session.cookie'));
    }

    protected function tearDown(): void
    {
        // Hook membuat cache config/route; hapus supaya tidak terbawa ke tes lain / lokal.
        foreach (['config.php', 'routes-v7.php'] as $file) {
            @unlink($this->app->bootstrapPath('cache/'.$file));
        }
        parent::tearDown();
    }
}
