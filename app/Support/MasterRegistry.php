<?php

namespace App\Support;

use App\Models\Budget;
use App\Models\FunctionType;
use App\Models\MeetingPackage;
use App\Models\MeetingRoom;
use App\Models\RoomType;
use App\Models\Segment;
use App\Models\SetupStyle;

/**
 * Daftar jenis master data dan field-nya. Satu controller + satu view
 * dipakai untuk semua jenis, jadi menambah master baru cukup di sini.
 *
 * Tipe field: text | number | money | textarea | boolean | rooms (pilih beberapa meeting room lain)
 */
class MasterRegistry
{
    public static function all(): array
    {
        $base = [
            'sort_order' => ['label' => 'Urutan', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0', 'max:999']],
            'is_active' => ['label' => 'Aktif', 'type' => 'boolean', 'rules' => ['nullable', 'boolean']],
        ];
        $name = ['name' => ['label' => 'Nama', 'type' => 'text', 'rules' => ['required', 'string', 'max:80'], 'unique' => true]];

        return [
            'meeting-rooms' => [
                'title' => 'Meeting Room',
                'model' => MeetingRoom::class,
                'fields' => $name + [
                    'floor' => ['label' => 'Lantai', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:30']],
                    'capacity_classroom' => ['label' => 'Kap. Classroom', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
                    'capacity_theater' => ['label' => 'Kap. Theater', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
                    'capacity_round_table' => ['label' => 'Kap. Round Table', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
                    'part_room_ids' => ['label' => 'Terdiri dari (ruang gabungan)', 'type' => 'rooms', 'rules' => ['nullable', 'array'],
                        'help' => 'Centang bila ruang ini gabungan dari ruang lain, mis. Jati = Jati 1 + Jati 2. Booking ruang gabungan otomatis memblokir bagiannya, dan sebaliknya.'],
                    'combinable_with' => ['label' => 'Catatan: bisa digabung dengan', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                ] + $base,
            ],
            'meeting-packages' => [
                'title' => 'Paket Meeting',
                'model' => MeetingPackage::class,
                'fields' => $name + [
                    'description' => ['label' => 'Keterangan', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                    'price_per_pax' => ['label' => 'Harga / pax', 'type' => 'money', 'rules' => ['nullable', 'numeric', 'min:0']],
                ] + $base,
            ],
            'room-types' => [
                'title' => 'Tipe Kamar',
                'model' => RoomType::class,
                'fields' => $name + [
                    'code' => ['label' => 'Kode', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:20']],
                    'default_rate' => ['label' => 'Rate default', 'type' => 'money', 'rules' => ['nullable', 'numeric', 'min:0']],
                ] + $base,
            ],
            'function-types' => ['title' => 'Type of Function', 'model' => FunctionType::class, 'fields' => $name + $base],
            'setup-styles' => ['title' => 'Set Up', 'model' => SetupStyle::class, 'fields' => $name + $base],
            'segments' => ['title' => 'Segment', 'model' => Segment::class, 'fields' => $name + $base],
            'budgets' => [
                'title' => 'Budget Bulanan',
                'model' => Budget::class,
                'order' => [['year', 'desc'], ['month', 'desc']],
                'fields' => [
                    'year' => ['label' => 'Tahun', 'type' => 'number', 'rules' => ['required', 'integer', 'min:2020', 'max:2100']],
                    'month' => ['label' => 'Bulan', 'type' => 'number', 'rules' => ['required', 'integer', 'min:1', 'max:12']],
                    'room_revenue' => ['label' => 'Budget Room', 'type' => 'money', 'rules' => ['required', 'numeric', 'min:0']],
                    'banquet_revenue' => ['label' => 'Budget Banquet', 'type' => 'money', 'rules' => ['required', 'numeric', 'min:0']],
                    'outlet_revenue' => ['label' => 'Budget F&B Outlet', 'type' => 'money', 'rules' => ['nullable', 'numeric', 'min:0']],
                    'other_revenue' => ['label' => 'Budget Other', 'type' => 'money', 'rules' => ['nullable', 'numeric', 'min:0']],
                ],
            ],
        ];
    }

    public static function get(string $key): array
    {
        $all = static::all();
        abort_unless(isset($all[$key]), 404);

        return $all[$key] + ['key' => $key];
    }
}
