@extends('layouts.app', ['title' => 'Input Budget '.$year])
@php
    use App\Http\Controllers\BudgetController;
    $monthNames = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $fields = BudgetController::FIELDS;
    $fmt = fn ($v) => $v === null || (float) $v == 0 ? '' : number_format((float) $v, 0, ',', '.');
    $rows = [];
    $prev = [];
    for ($m = 1; $m <= 12; $m++) {
        foreach ($fields as $f => $label) {
            $rows[$m][$f] = old("budget.$m.$f", $fmt($budgets[$m]->{$f} ?? null));
            $prev[$m][$f] = $fmt($previous[$m]->{$f} ?? null);
        }
    }
@endphp

@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <a href="{{ route('budget.index', ['year' => $year]) }}" class="text-[13px] font-semibold text-muted hover:text-ink">‹ Forecast vs Budget</a>
        <h1 class="mt-1 text-2xl font-extrabold">Input Budget {{ $year }}</h1>
        <p class="mt-1 text-sm text-muted">Isi 12 bulan sekaligus. Angka boleh diketik dengan titik (2.103.618.400) atau ditempel dari Excel.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('budget.edit', $year - 1) }}" class="btn-secondary">‹ {{ $year - 1 }}</a>
        <a href="{{ route('budget.edit', $year + 1) }}" class="btn-secondary">{{ $year + 1 }} ›</a>
    </div>
</div>

<form method="POST" action="{{ route('budget.update', $year) }}" class="card mt-5 p-5"
      x-data="budgetGrid(@js($rows), @js($prev), @js(array_keys($fields)))">
    @csrf
    @method('PUT')

    @if ($errors->any())
        <div class="mb-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800">{{ $errors->first() }}</div>
    @endif

    <div class="mb-3 flex flex-wrap items-center gap-2 text-sm">
        <button type="button" class="btn-secondary text-[13px]" @click="copyPrevious()" :disabled="!hasPrevious" :class="!hasPrevious && 'opacity-50'">
            Salin dari {{ $year - 1 }}
        </button>
        <button type="button" class="btn-secondary text-[13px]" @click="clearAll()">Kosongkan semua</button>
        <span class="text-xs text-muted">Bulan yang semua kolomnya kosong tidak disimpan.</span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[820px] text-[13px] tabular-nums">
            <thead class="text-xs text-muted">
                <tr class="border-b border-line">
                    <th scope="col" class="py-2 text-left">Bulan</th>
                    @foreach ($fields as $f => $label)
                        <th scope="col" class="px-2 text-right">Budget {{ $label }}</th>
                    @endforeach
                    <th scope="col" class="px-2 text-right">Room + Banquet</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($monthNames as $m => $name)
                    <tr class="border-b border-line/70">
                        <th scope="row" class="py-1.5 text-left font-semibold">{{ $name }}</th>
                        @foreach ($fields as $f => $label)
                            <td class="px-1 py-1">
                                <input class="input text-right" inputmode="numeric" aria-label="Budget {{ $label }} {{ $name }}"
                                       name="budget[{{ $m }}][{{ $f }}]" x-model="rows[{{ $m }}].{{ $f }}"
                                       @blur="format({{ $m }}, '{{ $f }}')" @paste="paste($event, {{ $m }}, '{{ $f }}')">
                            </td>
                        @endforeach
                        <td class="px-2 text-right font-semibold" x-text="money(rowMain({{ $m }}))"></td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="font-extrabold">
                <tr class="border-t-2 border-ink/20">
                    <th scope="row" class="py-2 text-left">Total {{ $year }}</th>
                    @foreach ($fields as $f => $label)
                        <td class="px-2 text-right" x-text="money(colTotal('{{ $f }}'))"></td>
                    @endforeach
                    <td class="px-2 text-right" x-text="money(colTotal('room_revenue') + colTotal('banquet_revenue'))"></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="mt-4 flex gap-2">
        <button class="btn-primary">Simpan budget {{ $year }}</button>
        <a href="{{ route('budget.index', ['year' => $year]) }}" class="btn-secondary">Batal</a>
    </div>
    <p class="mt-2 text-xs text-muted">Dashboard dan laporan Forecast vs Budget memakai Budget Room + Banquet. F&amp;B Outlet dan Other disimpan untuk catatan.</p>
</form>
@endsection
