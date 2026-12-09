<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Booking;
use App\Models\DailyRoomRevenue;
use App\Models\FunctionType;
use App\Models\MeetingRoom;
use App\Models\RoomType;
use App\Models\Segment;
use App\Models\SetupStyle;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk mencoba aplikasi di komputer lokal (Desember 2026, dari file Excel).
 * Jalankan: php artisan db:seed --class=DemoSeeder   — JANGAN dijalankan di server produksi.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('DemoSeeder tidak boleh dijalankan di production.');

            return;
        }

        $sales = [];
        foreach (['Lily', 'Vania', 'Fira', 'Ida', 'Retno'] as $name) {
            $sales[$name] = User::firstOrCreate(['name' => $name], ['role' => Role::Sales, 'password' => '11111']);
        }
        User::firstOrCreate(['name' => 'Manager'], ['role' => Role::Manager, 'password' => '22222']);
        User::firstOrCreate(['name' => 'GM'], ['role' => Role::Viewer, 'password' => '33333']);

        $room = fn (string $n) => MeetingRoom::where('name', $n)->value('id');
        $fn = fn (string $n) => FunctionType::where('name', $n)->value('id');
        $setup = fn (string $n) => SetupStyle::where('name', $n)->value('id');
        $seg = fn (string $n) => Segment::where('name', $n)->value('id');
        $type = fn (string $n) => RoomType::where('name', $n)->value('id');

        $data = [
            ['BCA KCU Magelang', 'Lily', 'confirm', 'Corporate', [], [['2026-12-01', '17:30', '21:00', 'Halfday Meeting', ['Cemara'], 120, 'Round Table', 180000]]],
            ['Graduation STMIK Bina Patria', 'Lily', 'confirm', 'Corporate', [], [['2026-12-05', '07:00', '13:00', 'Graduation', ['Semanggi Ballroom', 'Jati'], 717, 'Theater', 210000]]],
            ['Wedding Rahayu & Raden', 'Vania', 'confirm', 'Wedding / Social', [], [['2026-12-06', '07:00', '15:00', 'Wedding', ['Semanggi Ballroom', 'Jati'], 300, 'TBA', 160000]]],
            ['Persagi Kab. Magelang', 'Ida', 'tentative', 'Government', [], [['2026-12-05', '08:00', '12:00', 'Halfday Meeting', ['Cemara', 'Pakis 2'], 100, 'Classroom', 225000]]],
            ['Puskesmas Muntilan II', 'Retno', 'confirm', 'Government', [], [['2026-12-04', '12:00', '16:00', 'Seminar', ['Lili Paris'], 42, 'Classroom', 193000]]],
            ['Liberty Tour', 'Retno', 'confirm', 'Travel Agent', [['2026-12-04', '2026-12-06', 3, 'Premiere', 680000]], []],
            ['Abhinaya Tour', 'Retno', 'confirm', 'Travel Agent', [['2026-12-05', '2026-12-06', 23, 'Premiere', 700000]], []],
            ['BPKAD Mgl', 'Fira', 'confirm', 'Government', [], [['2026-12-09', '07:00', '17:00', 'Fullboard Meeting', ['Semanggi Ballroom'], 200, 'Classroom', 250000]]],
            ['Kementrian ATR/BPN', 'Fira', 'confirm', 'Government', [['2026-12-08', '2026-12-10', 20, 'Premiere Twin', 650000]], [['2026-12-09', '08:00', '17:00', 'Fullday Meeting', ['Palem', 'Pakis 2'], 45, 'Classroom', 220000]]],
            ['DPRKP Kab Mgl', 'Ida', 'tentative', 'Government', [], [['2026-12-10', '08:00', '12:00', 'Halfday Meeting', ['Aloevera'], 30, 'Classroom', 180000]]],
            ['Ruang Transit Barang PTITD', 'Lily', 'confirm', 'Corporate', [], array_map(fn ($d) => [sprintf('2026-12-%02d', $d), '07:00', '22:00', 'Room Rental', ['Lembayung'], 0, 'Existing', 0], range(1, 20))],
        ];

        foreach ($data as [$company, $salesName, $status, $segment, $rooms, $events]) {
            if (Booking::where('company_name', $company)->exists()) {
                continue;
            }
            $b = Booking::create([
                'company_name' => $company, 'sales_id' => $sales[$salesName]->id, 'status' => $status,
                'segment_id' => $seg($segment), 'created_by' => $sales[$salesName]->id,
            ]);
            foreach ($rooms as [$ci, $co, $qty, $rt, $rate]) {
                $b->rooms()->create(['room_type_id' => $type($rt), 'check_in' => $ci, 'check_out' => $co, 'rooms' => $qty, 'rate' => $rate]);
            }
            foreach ($events as [$date, $start, $end, $function, $venues, $pax, $setupName, $rate]) {
                $e = $b->events()->create([
                    'event_date' => $date, 'start_time' => $start, 'end_time' => $end, 'function_type_id' => $fn($function),
                    'setup_style_id' => $setup($setupName), 'pax' => $pax, 'package_rate' => $rate,
                ]);
                $e->meetingRooms()->sync(array_map($room, $venues));
            }
        }

        // Actual VHP contoh (total s/d 6 Des = Rp 337.889.965, 623 RN seperti di file Excel).
        $days = [[1, 95, 52100000], [2, 98, 53400000], [3, 101, 55900000], [4, 110, 59200000], [5, 118, 63889965], [6, 101, 53400000]];
        foreach ($days as [$d, $sold, $rev]) {
            DailyRoomRevenue::firstOrCreate(['business_date' => sprintf('2026-12-%02d', $d)], [
                'rooms_available' => 191, 'rooms_sold' => $sold, 'room_revenue' => $rev, 'is_locked' => true,
            ]);
        }

        $this->command?->info('Data demo dibuat. PIN: sales 11111, Manager 22222, GM (viewer) 33333.');
    }
}
