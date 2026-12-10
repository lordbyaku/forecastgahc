@extends('layouts.app', ['title' => 'Report by Segment'])
@php
    use App\Support\Format;
    $t = $report['total'];
    $segments = $report['segments'];
    $from = $report['from'];
    $to = $report['to'];
    $periodLabel = $from->isSameMonth($to) ? $from->translatedFormat('F Y') : $from->translatedFormat('M Y').' – '.$to->translatedFormat('M Y');
    $now = now()->toImmutable();
    $presets = [
        'Bulan ini' => [$now->format('Y-m'), $now->format('Y-m')],
        'Bulan lalu' => [$now->subMonthNoOverflow()->format('Y-m'), $now->subMonthNoOverflow()->format('Y-m')],
        'Tahun ini' => [$now->format('Y').'-01', $now->format('Y').'-12'],
        'Tahun lalu' => [($now->year - 1).'-01', ($now->year - 1).'-12'],
    ];
    $withRevenue = array_values(array_filter($segments, fn ($s) => $s['total'] > 0));
    $top = $withRevenue[0] ?? null;
    $chart = [
        'labels' => array_column($withRevenue, 'name'),
        'room' => array_map(fn ($s) => round($s['room_revenue']), $withRevenue),
        'banquet' => array_map(fn ($s) => round($s['banquet_revenue']), $withRevenue),
    ];
@endphp

@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <div class="text-[13px] font-semibold text-muted">Laporan</div>
        <h1 class="mt-1 text-2xl font-extrabold">Report by Segment — {{ $periodLabel }}</h1>
        <p class="mt-1 text-sm text-muted">Dari mana pendapatan tiap segment: kamar (per tipe kamar) dan banquet (per type of function). Hanya booking <b>confirm</b>.</p>
    </div>
    <form method="GET" action="{{ route('segments.index') }}" class="flex flex-wrap items-end gap-2">
        <div><label class="label text-xs" for="from">Dari bulan</label><input class="input" type="month" id="from" name="from" value="{{ $fromMonth }}"></div>
        <div><label class="label text-xs" for="to">Sampai bulan</label><input class="input" type="month" id="to" name="to" value="{{ $toMonth }}"></div>
        <button class="btn-primary">Tampilkan</button>
        <a href="{{ route('segments.export', ['from' => $fromMonth, 'to' => $toMonth]) }}" class="btn-secondary"><x-icon name="download" class="size-4" />Excel</a>
    </form>
</div>
<div class="mt-3 flex flex-wrap gap-2">
    @foreach ($presets as $label => [$pf, $pt])
        <a href="{{ route('segments.index', ['from' => $pf, 'to' => $pt]) }}"
           @class(['btn min-h-9 px-3 text-xs', 'border border-brand bg-brand-soft text-brand-dark' => $pf === $fromMonth && $pt === $toMonth, 'btn-secondary' => ! ($pf === $fromMonth && $pt === $toMonth)])>{{ $label }}</a>
    @endforeach
</div>

<div class="mt-5 grid grid-cols-[repeat(auto-fit,minmax(210px,1fr))] gap-4">
    <div class="card tilt p-4">
        <div class="text-xs font-semibold text-muted">Total pendapatan (confirm)</div>
        <div class="mt-1 text-2xl font-extrabold">{{ Format::short($t['total']) }}</div>
        <div class="mt-1 text-xs text-muted">{{ $t['bookings'] }} booking · {{ number_format($t['room_nights'], 0, ',', '.') }} RN · {{ number_format($t['pax'], 0, ',', '.') }} pax</div>
    </div>
    <div class="card tilt p-4">
        <div class="text-xs font-semibold text-muted">Room / Banquet</div>
        <div class="mt-1 text-2xl font-extrabold">{{ Format::short($t['room_revenue']) }} <span class="text-base font-bold text-muted">/ {{ Format::short($t['banquet_revenue']) }}</span></div>
        <div class="mt-1 text-xs text-muted">ARR booking {{ Format::short($t['arr']) }}</div>
    </div>
    <div class="card tilt p-4">
        <div class="text-xs font-semibold text-muted">Segment terbesar</div>
        <div class="mt-1 truncate text-2xl font-extrabold">{{ $top['name'] ?? '–' }}</div>
        <div class="mt-1 text-xs text-muted">@if ($top){{ Format::percent($top['share']) }} dari total · {{ Format::short($top['total']) }}@else Belum ada booking confirm di periode ini. @endif</div>
    </div>
    <div class="card tilt p-4">
        <div class="text-xs font-semibold text-muted">Pipeline (inquiry s/d tentative)</div>
        <div class="mt-1 text-2xl font-extrabold">{{ Format::short($t['pipeline']) }}</div>
        <div class="mt-1 text-xs text-muted">Belum confirm, tidak dihitung ke total.</div>
    </div>
</div>

@if ($withRevenue)
    <div class="mt-5 grid gap-5 xl:grid-cols-[3fr_2fr]">
        <section class="card min-w-0 p-5">
            <h2 class="text-base font-bold">Room vs Banquet per segment</h2>
            <div class="mt-2" x-data="segmentBars(@js($chart))" style="min-height: {{ max(220, count($withRevenue) * 46 + 80) }}px"></div>
        </section>
        <section class="card min-w-0 p-5">
            <h2 class="text-base font-bold">Porsi pendapatan</h2>
            <div class="mt-2" x-data="segmentDonut(@js(['labels' => $chart['labels'], 'values' => array_map(fn ($s) => round($s['total']), $withRevenue)]))"></div>
        </section>
    </div>
@endif

<section class="card mt-5 p-5" aria-labelledby="sum-title">
    <h2 id="sum-title" class="text-base font-bold">Ringkasan per segment</h2>
    <div class="mt-3 overflow-x-auto">
        <table class="table-base min-w-[900px] text-right tabular-nums">
            <thead>
                <tr>
                    <th scope="col" class="!text-left">Segment</th>
                    <th scope="col" class="!text-right">Booking</th>
                    <th scope="col" class="!text-right">Room Nights</th>
                    <th scope="col" class="!text-right">Room Revenue</th>
                    <th scope="col" class="!text-right">ARR</th>
                    <th scope="col" class="!text-right">Banquet Revenue</th>
                    <th scope="col" class="!text-right">Pax</th>
                    <th scope="col" class="!text-right">Total</th>
                    <th scope="col" class="w-40 !text-right">% Share</th>
                    <th scope="col" class="!text-right">Pipeline</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($segments as $s)
                    <tr>
                        <th scope="row" class="text-left font-bold"><a href="#seg-{{ $s['id'] }}" class="hover:text-brand">{{ $s['name'] }}</a></th>
                        <td>{{ $s['bookings'] ?: '–' }}</td>
                        <td>{{ $s['room_nights'] ? number_format($s['room_nights'], 0, ',', '.') : '–' }}</td>
                        <td title="{{ Format::rupiah($s['room_revenue']) }}">{{ $s['room_revenue'] ? Format::short($s['room_revenue']) : '–' }}</td>
                        <td>{{ $s['arr'] ? Format::short($s['arr']) : '–' }}</td>
                        <td title="{{ Format::rupiah($s['banquet_revenue']) }}">{{ $s['banquet_revenue'] ? Format::short($s['banquet_revenue']) : '–' }}</td>
                        <td>{{ $s['pax'] ? number_format($s['pax'], 0, ',', '.') : '–' }}</td>
                        <td class="font-bold" title="{{ Format::rupiah($s['total']) }}">{{ $s['total'] ? Format::short($s['total']) : '–' }}</td>
                        <td>
                            <div class="flex items-center justify-end gap-2">
                                <div class="h-1.5 w-20 overflow-hidden rounded-full bg-[#eef1f4]"><div class="h-1.5 rounded-full bg-brand" style="width: {{ round($s['share'] * 100) }}%"></div></div>
                                <span class="w-10 font-semibold">{{ Format::percent($s['share']) }}</span>
                            </div>
                        </td>
                        <td class="text-muted">{{ $s['pipeline'] ? Format::short($s['pipeline']) : '–' }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="font-extrabold">
                <tr>
                    <th scope="row" class="px-3 py-2.5 text-left">Total</th>
                    <td class="px-3">{{ $t['bookings'] }}</td>
                    <td class="px-3">{{ number_format($t['room_nights'], 0, ',', '.') }}</td>
                    <td class="px-3">{{ Format::short($t['room_revenue']) }}</td>
                    <td class="px-3">{{ Format::short($t['arr']) }}</td>
                    <td class="px-3">{{ Format::short($t['banquet_revenue']) }}</td>
                    <td class="px-3">{{ number_format($t['pax'], 0, ',', '.') }}</td>
                    <td class="px-3">{{ Format::short($t['total']) }}</td>
                    <td class="px-3">100%</td>
                    <td class="px-3">{{ Format::short($t['pipeline']) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
    <p class="mt-3 text-xs text-muted">Room revenue di laporan ini dihitung dari rate booking (kamar × malam di periode), karena data VHP tidak memiliki segment. Angkanya bisa berbeda dengan actual VHP di dashboard.</p>
</section>

<h2 class="mt-7 mb-3 text-lg font-extrabold">Sumber pendapatan tiap segment</h2>
<div class="grid grid-cols-[repeat(auto-fill,minmax(340px,1fr))] gap-5">
    @foreach ($segments as $s)
        <section id="seg-{{ $s['id'] }}" class="card scroll-mt-6 p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-base font-extrabold">{{ $s['name'] }}</h3>
                    <div class="text-xs text-muted">{{ $s['bookings'] }} booking · {{ Format::percent($s['share']) }} dari total</div>
                </div>
                <div class="text-right">
                    <div class="text-lg font-extrabold">{{ Format::short($s['total']) }}</div>
                    @if ($s['pipeline'] > 0)<div class="text-[11px] text-muted">+ pipeline {{ Format::short($s['pipeline']) }}</div>@endif
                </div>
            </div>

            @if ($s['total'] > 0)
                <div class="mt-3 flex h-2.5 overflow-hidden rounded-full bg-[#eef1f4]" title="Room {{ Format::percent($s['room_share']) }} · Banquet {{ Format::percent(1 - $s['room_share']) }}">
                    <div class="seg-room h-full" style="width: {{ round($s['room_share'] * 100, 1) }}%"></div>
                    <div class="seg-banquet h-full flex-1"></div>
                </div>
                <div class="mt-1.5 flex justify-between text-[11px] font-semibold">
                    <span><span class="seg-room mr-1 inline-block size-2 rounded-full"></span>Room {{ Format::short($s['room_revenue']) }} · {{ number_format($s['room_nights'], 0, ',', '.') }} RN</span>
                    <span><span class="seg-banquet mr-1 inline-block size-2 rounded-full"></span>Banquet {{ Format::short($s['banquet_revenue']) }} · {{ number_format($s['pax'], 0, ',', '.') }} pax</span>
                </div>

                <table class="mt-4 w-full text-[13px] tabular-nums">
                    <thead class="text-xs text-muted">
                        <tr class="border-b border-line"><th scope="col" class="py-1.5 text-left">Sumber</th><th scope="col" class="text-right">Qty</th><th scope="col" class="text-right">Revenue</th><th scope="col" class="w-14 text-right">%</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($s['sources'] as $src)
                            <tr class="border-b border-line/60">
                                <td class="py-1.5">
                                    <span @class(['mr-1 inline-block rounded px-1.5 py-0.5 text-[10px] font-bold', 'seg-room-badge' => $src['type'] === 'Room', 'seg-banquet-badge' => $src['type'] === 'Banquet'])>{{ $src['type'] }}</span>
                                    {{ $src['name'] }}
                                </td>
                                <td class="text-right text-muted">{{ number_format($src['qty'], 0, ',', '.') }} {{ $src['type'] === 'Room' ? 'RN' : 'pax' }}</td>
                                <td class="text-right font-semibold" title="{{ Format::rupiah($src['revenue']) }}">{{ Format::short($src['revenue']) }}</td>
                                <td class="text-right">{{ Format::percent($src['share']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                @if ($s['top_companies'])
                    <div class="mt-4 text-xs font-bold uppercase tracking-wide text-muted">Company terbesar</div>
                    <ol class="mt-1.5 space-y-1 text-[13px]">
                        @foreach ($s['top_companies'] as $company => $value)
                            <li class="flex justify-between gap-3"><span class="truncate">{{ $loop->iteration }}. {{ $company }}</span><span class="shrink-0 font-semibold">{{ Format::short($value) }}</span></li>
                        @endforeach
                    </ol>
                @endif
            @else
                <p class="mt-4 text-sm text-muted">Belum ada pendapatan confirm di periode ini.</p>
            @endif
        </section>
    @endforeach
</div>
@endsection
