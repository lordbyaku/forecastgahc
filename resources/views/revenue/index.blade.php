@extends('layouts.app', ['title' => 'Revenue Room (VHP)'])
@php
    use App\Support\Format;
    $sumRev = (float) $rows->sum('room_revenue');
    $sumSold = (int) $rows->sum('rooms_sold');
    $sumAvail = (int) $rows->sum('rooms_available');
    $e = $editing;
@endphp

@section('content')
<header class="mb-5 flex flex-wrap items-end justify-between gap-4">
    <div>
        <div class="text-[13px] font-semibold text-muted">Revenue Room (VHP) · Admin &amp; Manager</div>
        <h1 class="mt-1 text-2xl font-extrabold">Actual Room Revenue — {{ $month->translatedFormat('F Y') }}</h1>
    </div>
    <form method="GET" class="flex items-end gap-2">
        <div>
            <label class="label text-xs" for="period">Bulan</label>
            <input class="input" type="month" id="period" name="period" value="{{ $month->format('Y-m') }}" onchange="this.form.submit()">
        </div>
        <a class="btn-secondary" href="{{ route('reports.revenue', ['period' => $month->format('Y-m')]) }}"><x-icon name="download" class="size-4" />Export</a>
    </form>
</header>

<section class="mb-4 grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-4" aria-label="Ringkasan MTD">
    <div class="card p-4"><div class="text-[13px] font-semibold text-muted">Room revenue MTD</div><div class="mt-1 text-2xl font-extrabold">{{ Format::short($sumRev) }}</div>
        <div class="text-xs text-muted">@if ($budget && $budget->room_revenue > 0){{ Format::percent($sumRev / (float) $budget->room_revenue) }} dari budget {{ Format::short($budget->room_revenue) }}@else Budget belum diisi @endif</div></div>
    <div class="card p-4"><div class="text-[13px] font-semibold text-muted">Room sold MTD</div><div class="mt-1 text-2xl font-extrabold">{{ number_format($sumSold, 0, ',', '.') }} RN</div><div class="text-xs text-muted">{{ $rows->count() }} hari terinput</div></div>
    <div class="card p-4"><div class="text-[13px] font-semibold text-muted">Occupancy MTD</div><div class="mt-1 text-2xl font-extrabold">{{ $sumAvail ? Format::percent($sumSold / $sumAvail, 1) : '-' }}</div><div class="text-xs text-muted">room sold ÷ room available</div></div>
    <div class="card p-4"><div class="text-[13px] font-semibold text-muted">ARR MTD</div><div class="mt-1 text-2xl font-extrabold">{{ $sumSold ? Format::rupiah($sumRev / $sumSold) : '-' }}</div><div class="text-xs text-muted">revenue ÷ room sold</div></div>
</section>

<div class="flex flex-wrap items-start gap-5">
    <div class="flex flex-[1_1_400px] flex-col gap-4">
        <form method="POST" action="{{ route('revenue.store') }}" class="card space-y-4 p-5"
              x-data="{ avail: {{ (int) old('rooms_available', $e->rooms_available ?? $defaultAvailable ?? 0) }}, sold: {{ (int) old('rooms_sold', $e->rooms_sold ?? 0) }}, rev: '{{ old('room_revenue', $e ? number_format((float) $e->room_revenue, 0, ',', '.') : '') }}' }">
            @csrf
            <h2 class="font-extrabold">{{ $e ? 'Ubah' : 'Input' }} harian (dari laporan VHP)</h2>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label" for="business_date">Business date</label>
                    <input class="input" type="date" id="business_date" name="business_date" max="{{ now()->toDateString() }}" required value="{{ old('business_date', $e?->business_date->toDateString() ?? now()->subDay()->toDateString()) }}"></div>
                <div><label class="label" for="rooms_available">Room available</label>
                    <input class="input" type="number" min="1" id="rooms_available" name="rooms_available" x-model="avail" required></div>
                <div><label class="label" for="rooms_sold">Room sold</label>
                    <input class="input" type="number" min="0" id="rooms_sold" name="rooms_sold" x-model="sold" required></div>
                <div><label class="label" for="room_revenue">Room revenue nett (Rp)</label>
                    <input class="input" inputmode="numeric" id="room_revenue" name="room_revenue" x-model="rev" @blur="rev = parseNumber(rev) ? formatNumber(parseNumber(rev)) : ''" required></div>
                <div><label class="label" for="complimentary">Complimentary</label>
                    <input class="input" type="number" min="0" id="complimentary" name="complimentary" value="{{ old('complimentary', $e->complimentary ?? 0) }}"></div>
                <div><label class="label" for="house_use">House use</label>
                    <input class="input" type="number" min="0" id="house_use" name="house_use" value="{{ old('house_use', $e->house_use ?? 0) }}"></div>
            </div>
            <div class="flex flex-wrap gap-4 rounded-lg bg-[#f4f7f7] px-3 py-2 text-[13px] text-[#3d4752]">
                <span>Occ: <b x-text="avail > 0 ? (sold / avail * 100).toFixed(1) + '%' : '-'"></b></span>
                <span>ARR: <b x-text="sold > 0 ? 'Rp ' + formatNumber(parseNumber(rev) / sold) : '-'"></b></span>
                <span>RevPAR: <b x-text="avail > 0 ? 'Rp ' + formatNumber(parseNumber(rev) / avail) : '-'"></b></span>
            </div>
            <label class="flex items-center gap-2 text-[13px]"><input type="checkbox" name="lock" value="1" class="size-4 accent-brand" @checked(old('lock', $e?->is_locked ?? true))>Kunci tanggal ini setelah disimpan</label>
            <button class="btn-primary w-full">Simpan</button>
        </form>

        <section class="card space-y-3 p-5">
            <h2 class="font-extrabold">Import export VHP (.xlsx / .csv)</h2>
            <p class="text-xs leading-relaxed text-muted">Kolom wajib: <code>business_date, rooms_available, rooms_sold, room_revenue, complimentary, house_use</code>. Sistem menampilkan preview dulu sebelum disimpan.
                <a href="{{ route('revenue.template') }}" class="font-bold">Unduh template</a></p>
            <form method="POST" action="{{ route('revenue.import') }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                @csrf
                <label class="sr-only" for="file">File VHP</label>
                <input type="file" id="file" name="file" accept=".xlsx,.xls,.csv" required class="text-sm">
                <button class="btn-secondary">Preview</button>
            </form>
        </section>
    </div>

    <div class="min-w-0 flex-[999_1_560px] space-y-4">
        @if ($preview)
            <section class="card p-5">
                <h2 class="mb-3 font-extrabold">Preview import</h2>
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead><tr><th>Tanggal</th><th>Available</th><th>Sold</th><th class="text-right">Revenue</th><th>Keterangan</th></tr></thead>
                        <tbody>
                            @foreach ($preview as $p)
                                <tr @class(['bg-red-50' => $p['error']])>
                                    <td>{{ $p['business_date'] ?? '-' }}</td><td>{{ $p['rooms_available'] }}</td><td>{{ $p['rooms_sold'] }}</td>
                                    <td class="text-right">{{ Format::rupiah($p['room_revenue']) }}</td>
                                    <td class="text-xs {{ $p['error'] ? 'font-bold text-red-700' : 'text-muted' }}">{{ $p['error'] ?? 'OK' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <form method="POST" action="{{ route('revenue.import.confirm') }}" class="mt-3 flex gap-2">
                    @csrf
                    <button class="btn-primary">Simpan baris yang OK</button>
                    <a href="{{ route('revenue.index', ['period' => $month->format('Y-m')]) }}" class="btn-secondary">Batal</a>
                </form>
            </section>
        @endif

        <section class="card p-5">
            <h2 class="mb-3 font-extrabold">Riwayat input</h2>
            <div class="overflow-x-auto">
                <table class="table-base min-w-[680px]">
                    <thead><tr><th>Tanggal</th><th>Sold / Avail</th><th>Occ</th><th class="text-right">ARR</th><th class="text-right">Room revenue</th><th>Oleh</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($rows as $r)
                            <tr>
                                <td class="font-semibold whitespace-nowrap">{{ $r->business_date->translatedFormat('D, j M') }}</td>
                                <td>{{ $r->rooms_sold }} / {{ $r->rooms_available }}</td>
                                <td>{{ Format::percent($r->occupancy(), 1) }}</td>
                                <td class="text-right">{{ Format::rupiah($r->arr()) }}</td>
                                <td class="text-right font-bold">{{ Format::rupiah($r->room_revenue) }}</td>
                                <td class="text-xs">{{ $r->creator?->name }}<div class="text-muted">{{ $r->source }}</div></td>
                                <td>
                                    @if ($r->is_locked)<span class="badge bg-emerald-50 text-emerald-800">Terkunci</span>@else<span class="badge bg-amber-50 text-amber-800">Draft</span>@endif
                                </td>
                                <td class="whitespace-nowrap text-right">
                                    @if (! $r->is_locked || Gate::allows('unlock-revenue'))
                                        <a class="text-xs font-bold" href="{{ route('revenue.index', ['period' => $month->format('Y-m'), 'date' => $r->business_date->toDateString()]) }}">Ubah</a>
                                    @endif
                                    @if (! $r->is_locked || Gate::allows('unlock-revenue'))
                                        <form method="POST" action="{{ route('revenue.lock', $r) }}" class="inline">
                                            @csrf
                                            <button class="ml-2 text-xs font-bold text-muted hover:text-ink" title="{{ $r->is_locked ? 'Buka kunci' : 'Kunci' }}">{{ $r->is_locked ? 'Buka kunci' : 'Kunci' }}</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="py-8 text-center text-muted">Belum ada input untuk bulan ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-xs leading-relaxed text-muted">Tanggal yang sudah dikunci hanya bisa diubah Admin, dan setiap perubahan tercatat di Riwayat Perubahan. Dashboard memakai angka ini sebagai <b>Actual</b>; input sales dipakai sebagai <b>Forecast</b> untuk sisa bulan.</p>
        </section>
    </div>
</div>
@endsection
