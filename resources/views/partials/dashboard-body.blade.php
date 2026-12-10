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
    $budgetLabel = $summary['months_in_range'] > 1 ? 'budget '.$summary['months_in_range'].' bulan' : 'budget '.$summary['from']->translatedFormat('M Y');
@endphp
<section aria-label="Ringkasan KPI" class="grid grid-cols-[repeat(auto-fit,minmax(230px,1fr))] gap-4">
    @foreach ($summary['kpis'] as $kpi)
        <div class="card tilt flex flex-col gap-2 p-5">
            <div class="text-[13px] font-semibold text-muted">{{ $kpi['label'] }}</div>
            <div class="text-2xl font-extrabold" title="{{ Format::rupiah($kpi['value']) }}">{{ Format::short($kpi['value']) }}</div>
            @if ($kpi['budget'])
                <div class="h-2 overflow-hidden rounded-full bg-[#eef1f4]">
                    <div class="h-2 rounded-full bg-brand" style="width: {{ min(100, round($kpi['ratio'] * 100)) }}%"></div>
                </div>
                <div class="flex items-baseline justify-between gap-2 text-xs">
                    <span class="text-muted">Forecast vs budget</span>
                    <span class="font-bold">{{ Format::percent($kpi['ratio']) }}</span>
                </div>
                <div class="text-xs text-muted">{{ ucfirst($budgetLabel) }}: <b class="text-ink" title="{{ Format::rupiah($kpi['budget']) }}">{{ Format::short($kpi['budget']) }}</b></div>
                @if ($kpi['gap'] > 0)
                    <div class="kpi-gap kpi-gap-short rounded-lg px-2.5 py-1.5 text-xs font-bold" title="{{ Format::rupiah($kpi['gap']) }}">
                        Kurang {{ Format::short($kpi['gap']) }} ({{ Format::percent($kpi['gap_ratio']) }})
                    </div>
                @else
                    <div class="kpi-gap kpi-gap-over rounded-lg px-2.5 py-1.5 text-xs font-bold" title="{{ Format::rupiah(-$kpi['gap']) }}">
                        Tercapai, lebih {{ Format::short(-$kpi['gap']) }} (+{{ Format::percent(-$kpi['gap_ratio']) }})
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
        Revenue hanya tanggal {{ $summary['period']->label() }}; budget dihitung penuh per bulan.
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
