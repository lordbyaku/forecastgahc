<?php

namespace App\Http\Controllers;

use App\Models\MeetingRoom;
use App\Support\Format;
use App\Support\MasterRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    public function index(Request $request, string $type = 'meeting-rooms'): View
    {
        Gate::authorize('manage-master');
        $config = MasterRegistry::get($type);

        $query = $config['model']::query();
        foreach ($config['order'] ?? [['sort_order', 'asc'], ['name', 'asc']] as [$col, $dir]) {
            $query->orderBy($col, $dir);
        }

        return view('master.index', [
            'config' => $config,
            'items' => $query->get(),
            'tabs' => collect(MasterRegistry::all())->map(fn ($c) => $c['title']),
            'editing' => $request->filled('edit') ? $config['model']::find($request->query('edit')) : null,
            'allRooms' => $type === 'meeting-rooms' ? MeetingRoom::orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'part_room_ids']) : collect(),
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        Gate::authorize('manage-master');
        $config = MasterRegistry::get($type);
        $config['model']::create($this->validated($request, $config));

        return redirect()->route('master.index', $type)->with('status', $config['title'].' ditambahkan.');
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        Gate::authorize('manage-master');
        $config = MasterRegistry::get($type);
        $item = $config['model']::findOrFail($id);
        $item->update($this->validated($request, $config, $item));

        return redirect()->route('master.index', $type)->with('status', $config['title'].' diperbarui.');
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        Gate::authorize('manage-master');
        $config = MasterRegistry::get($type);
        $item = $config['model']::findOrFail($id);

        try {
            $item->delete();
        } catch (QueryException) {
            return back()->withErrors(['name' => 'Data ini sudah dipakai booking. Nonaktifkan saja (hilangkan centang Aktif).']);
        }

        return back()->with('status', $config['title'].' dihapus.');
    }

    private function validated(Request $request, array $config, ?Model $item = null): array
    {
        // Nilai uang boleh diketik "1.250.000".
        foreach ($config['fields'] as $key => $field) {
            if ($field['type'] === 'money' && $request->filled($key)) {
                $request->merge([$key => Format::parseNumber($request->input($key))]);
            }
        }

        $rules = [];
        $table = (new $config['model'])->getTable();
        foreach ($config['fields'] as $key => $field) {
            $rules[$key] = $field['rules'];
            if (! empty($field['unique'])) {
                $rules[$key][] = Rule::unique($table, $key)->ignore($item?->getKey());
            }
        }
        if ($config['key'] === 'budgets') {
            $rules['month'][] = Rule::unique($table, 'month')->where('year', $request->input('year'))->ignore($item?->getKey());
        }

        if ($config['key'] === 'meeting-rooms') {
            $rules['part_room_ids.*'] = ['integer', 'distinct', Rule::exists('meeting_rooms', 'id'), Rule::notIn(array_filter([$item?->getKey()]))];
        }

        $data = $request->validate($rules, ['month.unique' => 'Budget untuk bulan & tahun ini sudah ada.'], collect($config['fields'])->map(fn ($f) => $f['label'])->all());

        if ($config['key'] === 'meeting-rooms') {
            $data['part_room_ids'] = $this->validatedParts($data['part_room_ids'] ?? [], $item);
        }

        foreach ($config['fields'] as $key => $field) {
            if ($field['type'] === 'rooms') {
                continue;
            }
            if ($field['type'] === 'boolean') {
                $data[$key] = $request->boolean($key);
            } elseif (! array_key_exists($key, $data) || $data[$key] === '') {
                $data[$key] = null;
            }
            if ($key === 'sort_order') {
                $data[$key] = (int) ($data[$key] ?? 0);
            }
            if (in_array($key, ['outlet_revenue', 'other_revenue'], true)) {
                $data[$key] = $data[$key] ?? 0;
            }
        }

        return $data;
    }

    /**
     * Aturan ruang gabungan, supaya tidak berputar (A berisi B, B berisi A):
     * ruang bagian tidak boleh berupa ruang gabungan, dan ruang yang sudah menjadi bagian
     * ruang lain tidak boleh diberi bagian.
     *
     * @return list<int>|null
     */
    private function validatedParts(array $ids, ?Model $item): ?array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (! $ids) {
            return null;
        }

        $combined = MeetingRoom::whereIn('id', $ids)->get()->filter->isCombined();
        if ($combined->isNotEmpty()) {
            throw ValidationException::withMessages([
                'part_room_ids' => 'Ruang bagian tidak boleh berupa ruang gabungan: '.$combined->pluck('name')->join(', ').'.',
            ]);
        }
        if ($item) {
            $parent = MeetingRoom::where('id', '!=', $item->getKey())->get()
                ->first(fn ($r) => in_array($item->getKey(), $r->partIds(), true));
            if ($parent) {
                throw ValidationException::withMessages([
                    'part_room_ids' => "Ruang ini sudah menjadi bagian dari {$parent->name}, jadi tidak bisa diberi ruang bagian.",
                ]);
            }
        }

        return $ids;
    }
}
