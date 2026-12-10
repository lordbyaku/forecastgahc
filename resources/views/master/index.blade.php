@extends('layouts.app', ['title' => 'Master Data'])
@php
    use App\Support\Format;
    $item = $editing;
    $fields = $config['fields'];
    $monthNames = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $show = function ($row, $key, $field) use ($monthNames, $allRooms) {
        $v = $row->{$key};
        return match (true) {
            $field['type'] === 'boolean' => $v ? 'Ya' : 'Tidak',
            $field['type'] === 'money' => $v === null ? '-' : Format::rupiah($v),
            $key === 'month' => $monthNames[$v] ?? $v,
            $field['type'] === 'rooms' => $v ? $allRooms->whereIn('id', $v)->pluck('name')->join(' + ') : '-',
            default => $v ?? '-',
        };
    };
@endphp

@section('content')
<div class="text-[13px] font-semibold text-muted">Pengaturan · Admin &amp; Manager</div>
<h1 class="mt-1 mb-4 text-2xl font-extrabold">Master Data</h1>
@if ($config['key'] === 'budgets')
    <p class="mb-4 rounded-lg bg-brand-soft px-3 py-2 text-sm">Lebih cepat isi 12 bulan sekaligus di
        <a class="font-bold underline" href="{{ route('budget.edit', now()->year) }}">Input Budget setahun</a>.</p>
@endif

<nav aria-label="Jenis master data" class="mb-5 flex flex-wrap gap-1 border-b border-line">
    @foreach ($tabs as $key => $title)
        <a href="{{ route('master.index', $key) }}"
           @class(['-mb-px border-b-[3px] px-3 py-3 text-sm font-bold', 'border-brand text-brand-dark' => $key === $config['key'], 'border-transparent text-[#3d4752] hover:text-ink' => $key !== $config['key']])
           @if ($key === $config['key']) aria-current="page" @endif>{{ $title }}</a>
    @endforeach
</nav>

<div class="flex flex-wrap items-start gap-5">
    <section class="card min-w-0 flex-[999_1_640px] p-5">
        <h2 class="mb-3 font-extrabold">{{ $config['title'] }} ({{ $items->count() }})</h2>
        <div class="overflow-x-auto">
            <table class="table-base min-w-[640px]">
                <thead><tr>
                    @foreach ($fields as $key => $f)<th scope="col">{{ $f['label'] }}</th>@endforeach
                    <th scope="col"><span class="sr-only">Aksi</span></th>
                </tr></thead>
                <tbody>
                    @forelse ($items as $row)
                        <tr @class(['bg-brand-soft/50' => $item && $item->id === $row->id])>
                            @foreach ($fields as $key => $f)
                                <td @class(['font-bold' => $loop->first, 'whitespace-nowrap' => $f['type'] === 'money'])>{{ $show($row, $key, $f) }}</td>
                            @endforeach
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ route('master.index', [$config['key'], 'edit' => $row->id]) }}" class="text-xs font-bold">Edit</a>
                                <form method="POST" action="{{ route('master.destroy', [$config['key'], $row->id]) }}" class="inline" onsubmit="return confirm('Hapus data ini?')">
                                    @csrf @method('DELETE')
                                    <button class="ml-2 text-xs font-bold text-red-700">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($fields) + 1 }}" class="py-8 text-center text-muted">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <form method="POST" action="{{ $item ? route('master.update', [$config['key'], $item->id]) : route('master.store', $config['key']) }}"
          class="card flex-[1_1_320px] space-y-3 p-5 xl:sticky xl:top-6">
        @csrf
        @if ($item) @method('PUT') @endif
        <h2 class="font-extrabold">{{ $item ? 'Edit' : 'Tambah' }} {{ $config['title'] }}</h2>
        @foreach ($fields as $key => $f)
            @php $value = old($key, $item?->{$key} ?? ($f['type'] === 'boolean' ? true : ($key === 'year' ? now()->year : null))); @endphp
            @if ($f['type'] === 'rooms')
                @php $selected = array_map('intval', (array) ($value ?? [])); @endphp
                <fieldset>
                    <legend class="label">{{ $f['label'] }}</legend>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($allRooms as $r)
                            @continue($item && $r->id === $item->id)
                            <label class="flex cursor-pointer items-center gap-1.5 rounded-lg border border-line px-2 py-1 text-[13px] has-[:checked]:border-brand has-[:checked]:bg-brand-soft">
                                <input type="checkbox" name="{{ $key }}[]" value="{{ $r->id }}" class="size-3.5 accent-brand" @checked(in_array($r->id, $selected, true))>{{ $r->name }}
                            </label>
                        @endforeach
                    </div>
                    @if (! empty($f['help']))<p class="mt-1 text-xs text-muted">{{ $f['help'] }}</p>@endif
                    @error($key)<p class="error">{{ $message }}</p>@enderror
                </fieldset>
            @elseif ($f['type'] === 'boolean')
                <label class="flex items-center gap-2 text-sm font-semibold">
                    <input type="checkbox" name="{{ $key }}" value="1" class="size-4 accent-brand" @checked($value)>{{ $f['label'] }}
                </label>
            @else
                <div>
                    <label class="label" for="f-{{ $key }}">{{ $f['label'] }}</label>
                    @if ($key === 'month')
                        <select class="input" id="f-{{ $key }}" name="{{ $key }}">
                            @foreach ($monthNames as $n => $label)<option value="{{ $n }}" @selected((int) $value === $n)>{{ $label }}</option>@endforeach
                        </select>
                    @else
                        <input class="input" id="f-{{ $key }}" name="{{ $key }}"
                               @if ($f['type'] === 'number') type="number" min="0" @elseif ($f['type'] === 'money') inputmode="numeric" @endif
                               value="{{ $f['type'] === 'money' && is_numeric($value) ? number_format((float) $value, 0, ',', '.') : $value }}">
                    @endif
                </div>
            @endif
        @endforeach
        <div class="flex gap-2 pt-1">
            <button class="btn-primary">{{ $item ? 'Simpan perubahan' : 'Tambah' }}</button>
            @if ($item)<a href="{{ route('master.index', $config['key']) }}" class="btn-secondary">Batal</a>@endif
        </div>
        <p class="text-xs text-muted">Data yang sudah dipakai booking sebaiknya dinonaktifkan, bukan dihapus.</p>
    </form>
</div>
@endsection
