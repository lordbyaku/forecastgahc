{{-- Isi dashboard, dipakai halaman dashboard & halaman share read-only. --}}
@php
    use App\Support\Format;
    $monthNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $series = [
        ['name' => 'Actual VHP (room)', 'data' => array_values(array_map(fn ($m) => round($m['actual']), $chart))],
        ['name' => 'On the book (confirm)', 'data' => array_values(array_map(fn ($m) => round($m['forecast']), $chart))],
        ['name' => 'Budget room + banquet', 'data' => array_values(array_map(fn ($m) => round($m['budget']), $chart))],
    ];
    $maxSales = max(array_values($summary['per_sales']) ?: [1]);
@endphp

@php
    $partial = ! $summary['is_full_months'];
    $mp = $summary['month_period'];
    $monthLabel = $summary['months_in_range'] > 1 ? $mp->from->translatedFormat('M').'–'.$mp->to->translatedFormat('M Y') : $mp->from->translatedFormat('M Y');
    $daysLabel = $summary['period']->days().'/'.$mp->days().' hari';
@endphp
<section aria-label="Ringkasan KPI" class="grid grid-cols-[repeat(auto-fit,minmax(240px,1fr))] gap-4">
    @foreach ($summary['kpis'] as $kpi)
        @php
            $target = $partial ? $kpi['budget_prorata'] : $kpi['budget'];
            $tRatio = $partial ? $kpi['ratio_prorata'] : $kpi['ratio'];
            $tGap = $partial ? $kpi['gap_prorata'] : $kpi['gap'];
            $tGapRatio = $partial ? $kpi['gap_prorata_ratio'] : $kpi['gap_ratio'];
        @endphp
        <div class="card tilt flex flex-col gap-2 p-5">
            <div class="text-[13px] font-semibold text-muted">{{ $kpi['label'] }}</div>
            <div class="text-2xl font-extrabold" title="{{ Format::rupiah($kpi['value']) }}">{{ Format::short($kpi['value']) }}</div>
            @if ($kpi['budget'])
                <div class="h-2 overflow-hidden rounded-full bg-[#eef1f4]">
                    <div class="h-2 rounded-full bg-brand" style="width: {{ min(100, round($tRatio * 100)) }}%"></div>
                </div>
                <div class="flex items-baseline justify-between gap-2 text-xs">
                    <span class="text-muted">{{ $partial ? 'Target periode ('.$daysLabel.')' : 'Budget '.$monthLabel }}</span>
                    <b title="{{ Format::rupiah($target) }}">{{ Format::short($target) }}</b>
                </div>
                @if ($tGap > 0)
                    <div class="kpi-gap kpi-gap-short rounded-lg px-2.5 py-1.5 text-xs font-bold" title="{{ Format::rupiah($tGap) }}">
                        {{ Format::percent($tRatio) }} · kurang {{ Format::short($tGap) }} ({{ Format::percent($tGapRatio) }})
                    </div>
                @else
                    <div class="kpi-gap kpi-gap-over rounded-lg px-2.5 py-1.5 text-xs font-bold" title="{{ Format::rupiah(-$tGap) }}">
                        {{ Format::percent($tRatio) }} · tercapai, lebih {{ Format::short(-$tGap) }}
                    </div>
                @endif
                @if ($partial)
                    <div class="mt-1 space-y-1 border-t border-line pt-2 text-xs">
                        <div class="flex justify-between gap-2"><span class="text-muted">Proyeksi {{ $monthLabel }}</span>
                            <b title="{{ Format::rupiah($kpi['projection']) }}">{{ Format::short($kpi['projection']) }} · {{ Format::percent($kpi['projection_ratio']) }}</b></div>
                        <div class="flex justify-between gap-2"><span class="text-muted">Budget penuh</span><b title="{{ Format::rupiah($kpi['budget']) }}">{{ Format::short($kpi['budget']) }}</b></div>
                        <div class="flex justify-between gap-2"><span class="text-muted">Sisa yang harus dikejar</span>
                            @if ($kpi['remaining'] > 0)
                                <b class="kpi-remaining" title="{{ Format::rupiah($kpi['remaining']) }}">{{ Format::short($kpi['remaining']) }}</b>
                            @else
                                <b class="kpi-done">Budget tercapai</b>
                            @endif
                        </div>
                    </div>
                @endif
            @elseif ($kpi['budget'] === null)
                <div class="text-xs text-muted">Belum confirm, tidak dihitung ke total.</div>
            @else
                <div class="text-xs text-muted">Budget periode ini belum diisi.</div>
            @endif
        </div>
    @endforeach
</section>

<p class="mt-2 text-xs text-muted">
    <b>{{ \App\Support\RevenueBasis::label($summary['basis']) }}.</b>
    Room actual dari VHP
    @if ($summary['last_vhp_date'])
        s/d {{ $summary['last_vhp_date']->translatedFormat('j M Y') }} ({{ Format::rupiah($summary['room_actual']) }}, {{ $summary['room_sold_actual'] }} RN)
    @else
        (belum ada input di periode ini)
    @endif
    + forecast confirm {{ Format::rupiah($summary['room_forecast']) }} ({{ $summary['room_nights_forecast'] }} RN).
    @if (! $summary['period']->isFullMonth())
        Revenue hanya tanggal {{ $summary['period']->label() }}. Target periode = budget dibagi rata per hari × {{ $summary['period']->days() }} hari; proyeksi = revenue {{ $mp->label() }} penuh dibanding budget penuh.@unless ($readOnly ?? false) Rumus lengkap ada di <a href="{{ route('guide') }}#rumus-perhitungan" class="font-semibold underline">Panduan</a>.@endunless
    @endif
</p>

<div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-[3fr_2fr]">
    <section class="card min-w-0 p-5">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-base font-bold">Revenue per bulan {{ $year }}</h2>
            <span class="text-xs text-muted">Room + banquet, Rupiah</span>
        </div>
        <div class="mt-2" x-data="revenueChart(@js($series), @js($monthNames))"></div>
    </section>

    <section class="card flex flex-col gap-3 p-5">
        <h2 class="text-base font-bold">Pencapaian per Sales (confirm)</h2>
        @forelse ($summary['per_sales'] as $name => $value)
            <div class="flex items-center gap-3">
                <div class="w-20 truncate text-sm font-semibold">{{ $name }}</div>
                <div class="h-5 flex-1 overflow-hidden rounded-md bg-[#eef1f4]">
                    <div class="h-5 rounded-md bg-brand" style="width: {{ $maxSales > 0 ? round($value / $maxSales * 100) : 0 }}%"></div>
                </div>
                <div class="w-24 text-right text-sm font-bold">{{ Format::short($value) }}</div>
            </div>
        @empty
            <p class="text-sm text-muted">Belum ada booking confirm di periode ini.</p>
        @endforelse
        <div class="mt-auto flex flex-wrap gap-x-4 gap-y-1 border-t border-line pt-3 text-xs text-muted">
            @foreach ($summary['status_counts'] as $status => $count)
                <span>{{ ucfirst($status) }}: <b class="text-ink">{{ $count }}</b></span>
            @endforeach
        </div>
    </section>
</div>

@if ($gridAction)
    <div class="mt-4">
        @include('partials.availability-grid', ['action' => $gridAction, 'extra' => $gridExtra ?? []])
    </div>
@endif
