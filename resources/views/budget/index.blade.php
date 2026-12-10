@extends('layouts.app', ['title' => 'Forecast vs Budget '.$year])
@php
    use App\Support\Format;
    $months = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = $report['total'];
    $money = fn (float $v) => $v == 0 ? '–' : str_replace('Rp ', '', Format::short($v));
    $short = fn (float $v) => str_replace('Rp ', '', Format::short($v));
    $var = fn (float $v, bool $hasBudget) => $hasBudget ? ($v >= 0 ? 'text-emerald-700' : 'text-red-700') : 'text-muted';
    $pct = fn (?float $v) => $v === null ? '–' : Format::percent($v);
    $bar = fn (?float $v) => $v === null ? 0 : min(100, round($v * 100));
    $cards = [
        ['label' => 'Total Room + Banquet', 'value' => $t['total'], 'budget' => $t['budget_total'], 'pct' => $t['total_pct']],
        ['label' => 'Room (VHP + forecast)', 'value' => $t['room_total'], 'budget' => $t['budget_room'], 'pct' => $t['room_pct']],
        ['label' => 'Banquet (confirm)', 'value' => $t['banquet'], 'budget' => $t['budget_banquet'], 'pct' => $t['banquet_pct']],
    ];
@endphp

@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <div class="text-[13px] font-semibold text-muted">Sales &amp; Marketing Department</div>
        <h1 class="mt-1 text-2xl font-extrabold">Forecast vs Budget {{ $year }}</h1>
        <p class="mt-1 text-xs text-muted">{{ \App\Support\RevenueBasis::label($basis) }}.</p>
    </div>
    <div class="flex flex-wrap items-end gap-2">
        <form method="GET" action="{{ route('budget.index') }}" class="flex items-end gap-2">
            <div>
                <label class="label text-xs" for="year">Tahun</label>
                <select class="input" id="year" name="year" onchange="this.form.submit()">
                    @foreach (range(now()->year - 2, now()->year + 2) as $y)
                        <option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
        </form>
        <div><div class="label text-xs">Basis</div><x-basis-toggle :basis="$basis" /></div>
        <a href="{{ route('budget.export', ['year' => $year, 'basis' => $basis]) }}" class="btn-secondary"><x-icon name="download" class="size-4" />Excel</a>
        @can('manage-master')
            <a href="{{ route('budget.edit', $year) }}" class="btn-primary"><x-icon name="target" class="size-4" />Input budget {{ $year }}</a>
        @endcan
    </div>
</div>

<div class="mt-5 grid grid-cols-[repeat(auto-fit,minmax(220px,1fr))] gap-4">
    @foreach ($cards as $c)
        <div class="card tilt p-4">
            <div class="text-xs font-semibold text-muted">{{ $c['label'] }}</div>
            <div class="mt-1 text-2xl font-extrabold">{{ Format::short($c['value']) }}</div>
            @if ($c['budget'] > 0)
                <div class="mt-2 h-1.5 rounded-full bg-ground"><div class="h-1.5 rounded-full bg-brand" style="width: {{ $bar($c['pct']) }}%"></div></div>
                <div class="mt-1 text-xs text-muted">{{ $pct($c['pct']) }} dari budget {{ Format::short($c['budget']) }} ·
                    <span class="{{ $var($c['value'] - $c['budget'], true) }}">{{ $c['value'] - $c['budget'] >= 0 ? '+' : '' }}{{ Format::short($c['value'] - $c['budget']) }}</span></div>
            @else
                <div class="mt-2 text-xs text-muted">Budget {{ $year }} belum diisi.</div>
            @endif
        </div>
    @endforeach
    <div class="card tilt p-4">
        <div class="text-xs font-semibold text-muted">Pipeline (inquiry s/d tentative)</div>
        <div class="mt-1 text-2xl font-extrabold">{{ Format::short($t['pipeline']) }}</div>
        <div class="mt-2 text-xs text-muted">Belum confirm, tidak dihitung ke pencapaian.</div>
    </div>
</div>

<section class="card mt-5 p-5" aria-labelledby="tbl-title">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h2 id="tbl-title" class="text-base font-bold">Per bulan <span class="text-xs font-normal text-muted">(Rupiah; jt = juta, M = miliar)</span></h2>
        <p class="text-xs text-muted">Room = actual VHP + booking confirm setelah tanggal VHP terakhir. Banquet = acara confirm. Arahkan kursor ke angka untuk nilai lengkap.</p>
    </div>
    <div class="mt-3 overflow-x-auto">
        <table class="w-full min-w-[1100px] text-right text-[13px] tabular-nums">
            <thead class="text-xs text-muted">
                <tr class="border-b border-line">
                    <th rowspan="2" scope="col" class="py-2 text-left">Bulan</th>
                    <th colspan="6" scope="colgroup" class="border-l border-line px-2 text-center text-ink">Room</th>
                    <th colspan="4" scope="colgroup" class="border-l border-line px-2 text-center text-ink">Banquet</th>
                    <th colspan="4" scope="colgroup" class="border-l border-line px-2 text-center text-ink">Total</th>
                    <th rowspan="2" scope="col" class="border-l border-line px-2">Pipeline</th>
                </tr>
                <tr class="border-b border-line">
                    <th scope="col" class="border-l border-line px-2 py-1">Actual</th><th scope="col" class="px-2">Forecast</th><th scope="col" class="px-2">Total</th><th scope="col" class="px-2">Budget</th><th scope="col" class="px-2">Var</th><th scope="col" class="px-2">%</th>
                    <th scope="col" class="border-l border-line px-2">Confirm</th><th scope="col" class="px-2">Budget</th><th scope="col" class="px-2">Var</th><th scope="col" class="px-2">%</th>
                    <th scope="col" class="border-l border-line px-2">Total</th><th scope="col" class="px-2">Budget</th><th scope="col" class="px-2">Var</th><th scope="col" class="px-2">%</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['months'] as $m => $r)
                    @php $current = $year === now()->year && $m === now()->month; @endphp
                    <tr @class(['border-b border-line/70', 'bg-brand-soft/60' => $current])>
                        <th scope="row" class="py-2 text-left font-semibold">
                            <a href="{{ route('dashboard', \App\Support\Period::month($year, $m)->query('start', 'end')) }}" class="hover:text-brand">{{ $months[$m] }}</a>
                            @if ($current)<span class="ml-1 text-[10px] font-bold text-brand">bulan ini</span>@endif
                        </th>
                        <td class="border-l border-line px-2" title="{{ Format::rupiah($r['room_actual']) }}">{{ $money($r['room_actual']) }}</td>
                        <td class="px-2" title="{{ Format::rupiah($r['room_forecast']) }}">{{ $money($r['room_forecast']) }}</td>
                        <td class="px-2 font-semibold" title="{{ Format::rupiah($r['room_total']) }}">{{ $money($r['room_total']) }}</td>
                        <td class="px-2 text-muted" title="{{ Format::rupiah($r['budget_room']) }}">{{ $money($r['budget_room']) }}</td>
                        <td class="px-2 {{ $var($r['room_var'], $r['budget_room'] > 0) }}" title="{{ Format::rupiah($r['room_var']) }}">{{ $r['budget_room'] > 0 ? $short($r['room_var']) : '–' }}</td>
                        <td class="px-2 font-semibold">{{ $pct($r['room_pct']) }}</td>
                        <td class="border-l border-line px-2 font-semibold" title="{{ Format::rupiah($r['banquet']) }}">{{ $money($r['banquet']) }}</td>
                        <td class="px-2 text-muted" title="{{ Format::rupiah($r['budget_banquet']) }}">{{ $money($r['budget_banquet']) }}</td>
                        <td class="px-2 {{ $var($r['banquet_var'], $r['budget_banquet'] > 0) }}" title="{{ Format::rupiah($r['banquet_var']) }}">{{ $r['budget_banquet'] > 0 ? $short($r['banquet_var']) : '–' }}</td>
                        <td class="px-2 font-semibold">{{ $pct($r['banquet_pct']) }}</td>
                        <td class="border-l border-line px-2 font-bold" title="{{ Format::rupiah($r['total']) }}">{{ $money($r['total']) }}</td>
                        <td class="px-2 text-muted" title="{{ Format::rupiah($r['budget_total']) }}">{{ $money($r['budget_total']) }}</td>
                        <td class="px-2 {{ $var($r['total_var'], $r['budget_total'] > 0) }}" title="{{ Format::rupiah($r['total_var']) }}">{{ $r['budget_total'] > 0 ? $short($r['total_var']) : '–' }}</td>
                        <td class="px-2">
                            <div class="font-bold">{{ $pct($r['total_pct']) }}</div>
                            @if ($r['total_pct'] !== null)<div class="ml-auto mt-0.5 h-1 w-14 rounded-full bg-ground"><div class="h-1 rounded-full bg-brand" style="width: {{ $bar($r['total_pct']) }}%"></div></div>@endif
                        </td>
                        <td class="border-l border-line px-2 text-muted" title="{{ Format::rupiah($r['pipeline']) }}">{{ $money($r['pipeline']) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="font-extrabold">
                <tr class="border-t-2 border-ink/20">
                    <th scope="row" class="py-2 text-left">Total {{ $year }}</th>
                    <td class="border-l border-line px-2">{{ $money($t['room_actual']) }}</td>
                    <td class="px-2">{{ $money($t['room_forecast']) }}</td>
                    <td class="px-2">{{ $money($t['room_total']) }}</td>
                    <td class="px-2">{{ $money($t['budget_room']) }}</td>
                    <td class="px-2 {{ $var($t['room_var'], $t['budget_room'] > 0) }}">{{ $t['budget_room'] > 0 ? $short($t['room_var']) : '–' }}</td>
                    <td class="px-2">{{ $pct($t['room_pct']) }}</td>
                    <td class="border-l border-line px-2">{{ $money($t['banquet']) }}</td>
                    <td class="px-2">{{ $money($t['budget_banquet']) }}</td>
                    <td class="px-2 {{ $var($t['banquet_var'], $t['budget_banquet'] > 0) }}">{{ $t['budget_banquet'] > 0 ? $short($t['banquet_var']) : '–' }}</td>
                    <td class="px-2">{{ $pct($t['banquet_pct']) }}</td>
                    <td class="border-l border-line px-2">{{ $money($t['total']) }}</td>
                    <td class="px-2">{{ $money($t['budget_total']) }}</td>
                    <td class="px-2 {{ $var($t['total_var'], $t['budget_total'] > 0) }}">{{ $t['budget_total'] > 0 ? $short($t['total_var']) : '–' }}</td>
                    <td class="px-2">{{ $pct($t['total_pct']) }}</td>
                    <td class="border-l border-line px-2">{{ $money($t['pipeline']) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
    @if (! $t['has_budget'])
        <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-900">
            Budget {{ $year }} belum diisi.
            @can('manage-master')<a class="font-bold underline" href="{{ route('budget.edit', $year) }}">Input budget setahun sekaligus</a>.@endcan
        </p>
    @endif
</section>
@endsection
