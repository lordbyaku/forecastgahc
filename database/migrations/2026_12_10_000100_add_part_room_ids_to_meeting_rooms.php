<?php

use App\Models\MeetingRoom;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ruang gabungan: satu ruang bisa terdiri dari beberapa ruang bagian
 * (mis. Jati = Jati 1 + Jati 2). Dipakai untuk cek bentrok & availability.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meeting_rooms', function (Blueprint $table) {
            $table->json('part_room_ids')->nullable()->after('combinable_with');
        });

        // Database yang sudah berisi ruang lama ikut diberi susunan bawaan dari file Excel.
        if (MeetingRoom::query()->exists()) {
            MeetingRoom::applyDefaultLayout();
        }
    }

    public function down(): void
    {
        Schema::table('meeting_rooms', function (Blueprint $table) {
            $table->dropColumn('part_room_ids');
        });
    }
};
