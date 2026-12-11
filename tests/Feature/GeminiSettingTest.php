<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Support\GeminiConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiSettingTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'AIzaSyTESTkunciRahasia_1234567890abcd';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedMaster();
        Http::preventStrayRequests();
        config(['services.gemini.key' => '', 'services.gemini.model' => 'gemini-2.5-flash']);
    }

    public function test_hanya_admin_yang_bisa_membuka_dan_mengubah(): void
    {
        foreach ([Role::Manager, Role::Sales, Role::Viewer] as $role) {
            $user = $this->user($role);
            $this->actingAs($user)->get(route('settings.gemini'))->assertForbidden();
            $this->actingAs($user)->put(route('settings.gemini.update'), ['api_key' => self::KEY, 'model' => 'gemini-2.5-flash'])->assertForbidden();
            $this->actingAs($user)->delete(route('settings.gemini.destroy'))->assertForbidden();
        }
        $this->assertNull(Setting::get('gemini_api_key'));

        // Manager tetap bisa membuka Master Data, tapi tidak melihat tab AI.
        $this->actingAs($this->user(Role::Manager))->get(route('master.index'))->assertOk()->assertDontSee('AI Tanya Trisna');
        $this->actingAs($this->user(Role::Admin))->get(route('master.index'))->assertSee('AI Tanya Trisna');
    }

    public function test_kunci_disimpan_terenkripsi_dan_tidak_pernah_ditampilkan_utuh(): void
    {
        $admin = $this->user(Role::Admin);
        $this->actingAs($admin)->put(route('settings.gemini.update'), ['api_key' => self::KEY, 'model' => 'gemini-2.5-flash-lite'])
            ->assertRedirect(route('settings.gemini'));

        $stored = Setting::query()->find('gemini_api_key')->value;
        $this->assertStringNotContainsString(self::KEY, $stored);
        $this->assertSame(self::KEY, GeminiConfig::key());
        $this->assertSame('gemini-2.5-flash-lite', GeminiConfig::model());

        $this->actingAs($admin)->get(route('settings.gemini'))->assertOk()
            ->assertSee('Aktif · kunci dari aplikasi')
            ->assertSee('abcd')
            ->assertDontSee(self::KEY);

        $log = ActivityLog::where('action', 'settings')->latest('id')->first();
        $this->assertStringNotContainsString(self::KEY, json_encode($log->changes));

        // Kosongkan kunci saat simpan = kunci lama tetap dipakai.
        $this->actingAs($admin)->put(route('settings.gemini.update'), ['api_key' => '', 'model' => 'gemini-2.5-flash']);
        $this->assertSame(self::KEY, GeminiConfig::key());
    }

    public function test_kunci_aplikasi_mengalahkan_env_dan_hapus_kembali_ke_env(): void
    {
        config(['services.gemini.key' => 'kunci-dari-env-xxxxxxxxxxxxxxxx']);
        $admin = $this->user(Role::Admin);
        $this->actingAs($admin)->get(route('settings.gemini'))->assertSee('kunci dari file .env');

        $this->actingAs($admin)->put(route('settings.gemini.update'), ['api_key' => self::KEY, 'model' => 'gemini-2.5-flash']);
        $this->assertSame(self::KEY, GeminiConfig::key());

        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'Halo']]]]]])]);
        $this->actingAs($this->user(Role::Sales))->postJson(route('trisna.ask'), ['message' => 'halo'])->assertJsonPath('source', 'gemini');
        Http::assertSent(fn (Request $r) => $r->header('x-goog-api-key')[0] === self::KEY);

        $this->actingAs($admin)->delete(route('settings.gemini.destroy'))->assertRedirect();
        $this->assertSame('kunci-dari-env-xxxxxxxxxxxxxxxx', GeminiConfig::key());
    }

    public function test_validasi_dan_tes_kunci(): void
    {
        $admin = $this->user(Role::Admin);
        $this->actingAs($admin)->put(route('settings.gemini.update'), ['api_key' => 'ada spasi dan <script>', 'model' => 'gemini-2.5-flash'])
            ->assertSessionHasErrors('api_key');
        $this->actingAs($admin)->put(route('settings.gemini.update'), ['api_key' => self::KEY, 'model' => 'model-lain'])
            ->assertSessionHasErrors('model');

        $this->actingAs($admin)->put(route('settings.gemini.update'), ['api_key' => self::KEY, 'model' => 'gemini-2.5-flash']);

        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()
            ->push(['name' => 'models/gemini-2.5-flash'])
            ->push(['error' => ['status' => 'PERMISSION_DENIED']], 403)]);
        $this->actingAs($admin)->from(route('settings.gemini'))->post(route('settings.gemini.test'))
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'Kunci valid'));

        $this->actingAs($admin)->from(route('settings.gemini'))->post(route('settings.gemini.test'))
            ->assertSessionHasErrors('api_key');
    }
}
