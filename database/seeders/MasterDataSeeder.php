<?php

namespace Database\Seeders;

use App\Models\Budget;
use App\Models\FunctionType;
use App\Models\MeetingPackage;
use App\Models\MeetingRoom;
use App\Models\RoomType;
use App\Models\Segment;
use App\Models\SetupStyle;
use Illuminate\Database\Seeder;

/**
 * Master data awal, diambil dari isian file Excel "Forecast Update January - December 2026".
 * Kapasitas ruang & harga paket dikosongkan: isi lewat menu Master Data.
 *
 * Seeder ini ikut jalan di setiap deploy, jadi tiap tabel HANYA diisi bila masih kosong.
 * Data yang sudah diubah, dinonaktifkan, atau dihapus admin tidak dimunculkan lagi.
 */
class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $rooms = [
            ['Semanggi Ballroom', 'Jati, Cemara'],
            ['Jati', 'Semanggi Ballroom'],
            ['Cemara', 'Pakis 1, Pakis 2'],
            ['Pakis 1', 'Cemara'],
            ['Pakis 2', 'Cemara, Palem'],
            ['Palem', 'Pakis 2'],
            ['Aloevera', 'Lili Paris'],
            ['Lili Paris', 'Aloevera'],
            ['Lembayung', null],
            ['Limaran Sky Lounge', null],
            ['Pandan Resto', null],
        ];
        foreach (MeetingRoom::exists() ? [] : $rooms as $i => [$name, $combo]) {
            MeetingRoom::firstOrCreate(['name' => $name], ['combinable_with' => $combo, 'sort_order' => $i + 1]);
        }

        $packages = [
            ['Halfday Meeting', '1x coffee break + 1x makan'],
            ['Fullday Meeting', '2x coffee break + 1x makan'],
            ['Fullboard Meeting', '3x makan + 2x coffee break'],
            ['Lunch Package', 'Makan siang'],
            ['Dinner Package', 'Makan malam'],
            ['Graduation Package', null],
            ['Room Rental', 'Sewa ruang saja'],
        ];
        foreach (MeetingPackage::exists() ? [] : $packages as $i => [$name, $desc]) {
            MeetingPackage::firstOrCreate(['name' => $name], ['description' => $desc, 'sort_order' => $i + 1]);
        }

        $roomTypes = [
            ['Deluxe', 'DLX'], ['Grand Deluxe', 'GRD'], ['Premiere', 'PRE'], ['Premiere King', 'PRK'],
            ['Premiere Twin', 'PRT'], ['Grand Premiere', 'GPRE'], ['Junior Suite', 'JST'],
            ['Executive Suite', 'EST'], ['Presidential Suite', 'PST'], ['Extra Bed', 'EB'],
        ];
        foreach (RoomType::exists() ? [] : $roomTypes as $i => [$name, $code]) {
            RoomType::firstOrCreate(['name' => $name], ['code' => $code, 'sort_order' => $i + 1]);
        }

        $simple = [
            FunctionType::class => ['Halfday Meeting', 'Fullday Meeting', 'Fullboard Meeting', 'Training', 'Seminar', 'Lunch Package', 'Dinner Package', 'Coffee Break', 'Graduation', 'Gladi Bersih', 'Wedding', 'Food Tasting', 'Table Manner', 'Room Rental', 'Maintenance', 'Lainnya'],
            SetupStyle::class => ['Classroom', 'Theater', 'Round Table', 'U-Shape', 'Double U-Shape', 'Long Table', 'Square Table', 'Existing', 'TBA'],
            Segment::class => ['Corporate', 'Government', 'Travel Agent', 'Wedding / Social', 'Individual'],
        ];
        foreach ($simple as $model => $names) {
            foreach ($model::exists() ? [] : $names as $i => $name) {
                $model::firstOrCreate(['name' => $name], ['sort_order' => $i + 1]);
            }
        }

        // Budget Desember 2026 dari file "Forecast Revenue May - December 2026".
        if (Budget::exists()) {
            return;
        }
        Budget::firstOrCreate(['year' => 2026, 'month' => 12], [
            'room_revenue' => 2103618400,
            'banquet_revenue' => 666100000,
            'outlet_revenue' => 611721838,
            'other_revenue' => 48807358,
        ]);
    }
}
