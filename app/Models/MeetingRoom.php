<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class MeetingRoom extends Model
{
    use LogsActivity;

    /**
     * Susunan ruang bawaan (dari pemakaian di file Excel), urut sesuai tampilan.
     * Nilai array = nama ruang bagian; ruang gabungan dianggap memakai semua bagiannya.
     */
    public const DEFAULT_LAYOUT = [
        'Semanggi Ballroom' => [],
        'Jati' => ['Jati 1', 'Jati 2'],
        'Jati 1' => [],
        'Jati 2' => [],
        'Cemara' => ['Cemara 1', 'Cemara 2'],
        'Cemara 1' => [],
        'Cemara 2' => [],
        'Pakis' => ['Pakis 1', 'Pakis 2'],
        'Pakis 1' => [],
        'Pakis 2' => [],
        'Palem' => [],
        'Aloevera' => [],
        'Lili Paris' => [],
        'Lembayung' => [],
        'Limaran Sky Lounge' => [],
        'Pandan Resto' => [],
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'part_room_ids' => 'array'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    public function events(): BelongsToMany
    {
        return $this->belongsToMany(BookingEvent::class);
    }

    /** @return list<int> */
    public function partIds(): array
    {
        return array_values(array_map('intval', $this->part_room_ids ?? []));
    }

    public function isCombined(): bool
    {
        return $this->partIds() !== [];
    }

    /**
     * "Jejak" fisik tiap ruang: daftar ruang dasar (tanpa bagian) yang terpakai.
     * Ruang biasa → dirinya sendiri; ruang gabungan → semua ruang bagiannya.
     *
     * @return array<int, list<int>>
     */
    public static function footprints(?Collection $rooms = null): array
    {
        $rooms ??= static::query()->get(['id', 'part_room_ids']);
        $byId = $rooms->keyBy('id');

        $resolve = function (int $id, array $seen) use (&$resolve, $byId): array {
            $parts = $byId->get($id)?->partIds() ?? [];
            if (! $parts || in_array($id, $seen, true)) {
                return [$id];
            }
            $out = [];
            foreach ($parts as $part) {
                $out = array_merge($out, $resolve($part, [...$seen, $id]));
            }

            return array_values(array_unique($out));
        };

        $result = [];
        foreach ($byId->keys() as $id) {
            $result[$id] = $resolve($id, []);
        }

        return $result;
    }

    /**
     * Semua ruang yang memakai area fisik yang sama dengan ruang yang dipilih:
     * dirinya, bagiannya, dan ruang gabungan yang mencakupnya.
     *
     * @param  list<int>  $roomIds
     * @return list<int>
     */
    public static function overlappingIds(array $roomIds, ?array $footprints = null): array
    {
        $footprints ??= static::footprints();
        $wanted = [];
        foreach ($roomIds as $id) {
            $wanted = array_merge($wanted, $footprints[(int) $id] ?? [(int) $id]);
        }

        $ids = [];
        foreach ($footprints as $id => $fp) {
            if (array_intersect($fp, $wanted)) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique([...$ids, ...array_map('intval', $roomIds)]));
    }

    /**
     * Menerapkan DEFAULT_LAYOUT: membuat ruang bagian yang belum ada, mengisi bagian ruang gabungan
     * (hanya bila ruang itu belum punya bagian), dan merapikan urutan. Ruang lain tidak diubah.
     */
    public static function applyDefaultLayout(): void
    {
        $order = 1;
        foreach (array_keys(self::DEFAULT_LAYOUT) as $name) {
            $room = static::firstOrCreate(['name' => $name], ['sort_order' => $order]);
            $room->forceFill(['sort_order' => $order++])->saveQuietly();
        }
        foreach (self::DEFAULT_LAYOUT as $name => $parts) {
            $room = static::where('name', $name)->first();
            if ($parts && $room && ! $room->isCombined()) {
                $room->forceFill(['part_room_ids' => static::whereIn('name', $parts)->pluck('id')->all()])->saveQuietly();
            }
        }
    }
}
