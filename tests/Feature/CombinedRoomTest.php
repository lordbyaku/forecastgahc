<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Booking;
use App\Models\MeetingRoom;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CombinedRoomTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedMaster();
    }

    private function room(string $name): int
    {
        return MeetingRoom::where('name', $name)->value('id');
    }

    private function book(string $room, string $status = 'confirm', string $start = '08:00', string $end = '12:00', array $extra = [])
    {
        $manager = $this->user(Role::Manager);

        return $this->actingAs($manager)->post(route('bookings.store'), [
            'company_name' => 'PT '.$room.' '.uniqid(),
            'status' => $status,
            'sales_id' => $manager->id,
            'events' => [[
                'event_date' => '2026-12-15', 'start_time' => $start, 'end_time' => $end,
                'pax' => 50, 'package_rate' => '0', 'meeting_room_ids' => [$this->room($room)],
            ]],
        ] + $extra);
    }

    public function test_seeder_membuat_ruang_gabungan_dari_excel(): void
    {
        $jati = MeetingRoom::where('name', 'Jati')->first();

        $this->assertEqualsCanonicalizing([$this->room('Jati 1'), $this->room('Jati 2')], $jati->partIds());
        $this->assertTrue(MeetingRoom::where('name', 'Pakis')->first()->isCombined());
        $this->assertFalse(MeetingRoom::where('name', 'Semanggi Ballroom')->first()->isCombined());
    }

    public function test_booking_ruang_bagian_bentrok_dengan_ruang_gabungan(): void
    {
        $this->book('Jati 1')->assertSessionHasNoErrors();

        $this->book('Jati')->assertSessionHasErrors('events.0.meeting_room_ids');
        $this->assertSame(1, Booking::count());
    }

    public function test_booking_ruang_gabungan_bentrok_dengan_ruang_bagian(): void
    {
        $this->book('Cemara')->assertSessionHasNoErrors();

        $this->book('Cemara 2')->assertSessionHasErrors('events.0.meeting_room_ids');
    }

    public function test_ruang_bagian_berbeda_dan_jam_berbeda_tidak_bentrok(): void
    {
        $this->book('Jati 1')->assertSessionHasNoErrors();

        $this->book('Jati 2')->assertSessionHasNoErrors();                 // bagian lain
        $this->book('Jati', 'confirm', '13:00', '17:00')->assertSessionHasNoErrors(); // jam lain
        $this->book('Cemara')->assertSessionHasNoErrors();                 // ruang lain
        $this->assertSame(4, Booking::count());
    }

    public function test_cek_bentrok_langsung_di_form_ikut_ruang_gabungan(): void
    {
        $this->book('Pakis 1');

        $this->actingAs($this->user(Role::Sales))
            ->getJson(route('availability.check', [
                'date' => '2026-12-15', 'start' => '10:00', 'end' => '11:00', 'rooms' => [$this->room('Pakis')],
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'conflicts');
    }

    public function test_grid_menandai_ruang_terkait_sebagai_via(): void
    {
        $this->book('Jati');

        $grid = app(AvailabilityService::class)->grid(CarbonImmutable::parse('2026-12-14'), CarbonImmutable::parse('2026-12-20'));

        $this->assertNull($grid['cells'][$this->room('Jati')]['2026-12-15'][0]['via']);
        $this->assertSame('Jati', $grid['cells'][$this->room('Jati 1')]['2026-12-15'][0]['via']);
        $this->assertSame('Jati', $grid['cells'][$this->room('Jati 2')]['2026-12-15'][0]['via']);
        $this->assertArrayNotHasKey($this->room('Cemara'), $grid['cells']);
    }

    public function test_master_data_menolak_susunan_berputar(): void
    {
        $admin = $this->user(Role::Admin);
        $jati = MeetingRoom::where('name', 'Jati')->first();

        // Ruang bagian tidak boleh berupa ruang gabungan.
        $this->actingAs($admin)->post(route('master.store', 'meeting-rooms'), [
            'name' => 'Grand Hall', 'is_active' => '1', 'part_room_ids' => [$jati->id],
        ])->assertSessionHasErrors('part_room_ids');

        // Ruang yang sudah jadi bagian tidak boleh diberi bagian.
        $this->actingAs($admin)->put(route('master.update', ['meeting-rooms', $this->room('Jati 1')]), [
            'name' => 'Jati 1', 'is_active' => '1', 'part_room_ids' => [$this->room('Palem')],
        ])->assertSessionHasErrors('part_room_ids');

        // Susunan valid tersimpan.
        $this->actingAs($admin)->post(route('master.store', 'meeting-rooms'), [
            'name' => 'Palem Aloevera', 'is_active' => '1', 'part_room_ids' => [$this->room('Palem'), $this->room('Aloevera')],
        ])->assertSessionHasNoErrors();
        $this->assertTrue(MeetingRoom::where('name', 'Palem Aloevera')->first()->isCombined());
    }
}
