{{--
    Grid ketersediaan ruang meeting (ruang x tanggal).
    Variabel: $grid, $from, $to, $readOnly, $action (URL form filter), $extra (query tambahan, opsional)
--}}
@php
    $extra = $extra ?? [];
    $partIds = $grid['rooms']->flatMap(fn ($r) => $r->partIds())->unique()->values()->all();
    $weekStart = $from->startOfWeek();
    $nav = [
        ['label' => '‹ Minggu lalu', 'from' => $weekStart->subWeek(), 'active' => false],
        ['label' => 'Minggu ini', 'from' => now()->toImmutable()->startOfWeek(), 'active' => $from->isSameDay(now()->startOfWeek()) && $from->diffInDays($to) == 6],
        ['label' => 'Minggu depan ›', 'from' => $weekStart->addWeek(), 'active' => false],
    ];
@endphp
<section class="card p-5" aria-labelledby="avail-title">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h2 id="avail-title" class="text-base font-bold">
            Availability Meeting Room — {{ $from->translatedFormat('j M') }} s/d {{ $to->translatedFormat('j M Y') }}
        </h2>
        <div class="flex flex-wrap items-end gap-2">
            @foreach ($nav as $n)
                <a href="{{ $action }}?{{ http_build_query($extra + ['from' => $n['from']->toDateString(), 'to' => $n['from']->addDays(6)->toDateString()]) }}#avail-title"
                   @class(['btn text-[13px]', 'border border-brand bg-brand-soft text-brand-dark' => $n['active'], 'btn-secondary' => ! $n['active']])>{{ $n['label'] }}</a>
            @endforeach
            <form method="GET" action="{{ $action }}#avail-title" class="flex flex-wrap items-end gap-2">
                @foreach ($extra as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                <div>
                    <label class="label text-xs" for="avail-from">Dari tanggal</label>
                    <input class="input" type="date" id="avail-from" name="from" value="{{ $from->toDateString() }}">
                </div>
                <div>
                    <label class="label text-xs" for="avail-to">Sampai tanggal</label>
                    <input class="input" type="date" id="avail-to" name="to" value="{{ $to->toDateString() }}">
                </div>
                <button class="btn bg-ink text-white hover:bg-black">Tampilkan</button>
            </form>
        </div>
    </div>

    <div class="mt-3 flex flex-wrap gap-4 text-xs text-muted">
        <span class="flex items-center gap-1.5"><span class="size-3 rounded bg-brand"></span>Confirm</span>
        <span class="flex items-center gap-1.5"><span class="size-3 rounded border border-dashed border-accent bg-[#f6d9b8]"></span>Tentative</span>
        <span class="flex items-center gap-1.5"><span class="size-3 rounded border border-slate-300 bg-white"></span>Inquiry / Lead</span>
        <span class="flex items-center gap-1.5"><span class="size-3 rounded border border-dashed border-slate-400 bg-[repeating-linear-gradient(135deg,#eef1f4_0_3px,#e2e7ec_3px_6px)]"></span>Terpakai via ruang gabungan</span>
        <span class="flex items-center gap-1.5"><span class="size-3 rounded bg-ground"></span>Kosong</span>
    </div>

    <div class="mt-3 overflow-x-auto">
        {{-- Kolom nama ruang dibekukan (sticky); yang bergeser ke samping hanya tanggal. --}}
        <table class="w-full min-w-[760px] table-fixed border-separate border-spacing-1 text-xs sm:min-w-[900px]">
            <thead>
                <tr>
                    <th scope="col" class="avail-sticky w-28 text-left font-bold text-muted sm:w-40">Ruang</th>
                    @foreach ($grid['dates'] as $date)
                        <th scope="col" @class(['px-1 text-left font-bold', 'text-brand' => $date->isToday(), 'text-muted' => ! $date->isToday()])>
                            {{ $date->translatedFormat('D j') }}
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($grid['rooms'] as $room)
                    <tr>
                        <th scope="row" @class(['avail-sticky text-left text-[13px] font-semibold leading-tight', 'pl-3 font-medium text-muted' => in_array($room->id, $partIds, true)])>
                            {{ $room->name }}
                            @if ($room->isCombined())<div class="text-[10px] font-normal text-muted">gabungan</div>@endif
                        </th>
                        @foreach ($grid['dates'] as $date)
                            @php $items = $grid['cells'][$room->id][$date->toDateString()] ?? []; @endphp
                            <td class="h-11 align-top">
                                @if ($items)
                                    <div class="space-y-1">
                                        @foreach ($items as $it)
                                            @php
                                                $cls = match ($it['status']->value) {
                                                    'confirm' => 'bg-brand text-white',
                                                    'tentative' => 'border border-dashed border-accent bg-[#f6d9b8] text-[#7a3907]',
                                                    default => 'border border-slate-300 bg-white text-ink',
                                                };
                                                $via = $it['via'] ?? null;
                                                if ($via) {
                                                    // Terisi tidak langsung (lewat ruang gabungan / ruang bagian): tampil lebih samar.
                                                    $cls = 'border border-dashed border-slate-400 bg-[repeating-linear-gradient(135deg,#eef1f4_0_6px,#e2e7ec_6px_12px)] text-slate-600';
                                                }
                                                $tip = $it['company'].' · '.$it['time'].' · '.$it['pax'].' pax · '.$it['status']->label().($it['sales'] ? ' · '.$it['sales'] : '').($via ? ' · dipakai via '.$via : '');
                                            @endphp
                                            @if ($readOnly)
                                                <div class="rounded-lg px-2 py-1 leading-tight {{ $cls }}" title="{{ $tip }}">
                                                    <div class="truncate font-bold">{{ $it['company'] }}</div><div class="truncate">{{ $via ? 'via '.$via : $it['time'] }}</div>
                                                </div>
                                            @else
                                                <a href="{{ route('bookings.show', $it['booking_id']) }}" class="block rounded-lg px-2 py-1 leading-tight {{ $cls }}" title="{{ $tip }}">
                                                    <div class="truncate font-bold">{{ $it['company'] }}</div><div class="truncate">{{ $via ? 'via '.$via : $it['time'] }}</div>
                                                </a>
                                            @endif
                                        @endforeach
                                    </div>
                                @elseif (! $readOnly && auth()->user()?->canWrite())
                                    <a href="{{ route('bookings.create', ['date' => $date->toDateString(), 'room' => $room->id]) }}"
                                       class="block h-11 rounded-lg bg-ground hover:bg-brand-soft" aria-label="Buat inquiry {{ $room->name }} {{ $date->translatedFormat('j M') }}"></a>
                                @else
                                    <div class="h-11 rounded-lg bg-ground"></div>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($grid['dates']) + 1 }}" class="py-6 text-center text-muted">Belum ada meeting room aktif di Master Data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @unless ($readOnly)
        <p class="mt-2 text-xs text-muted">Klik kotak kosong untuk langsung membuat inquiry pada ruang &amp; tanggal tersebut. Rentang maksimal 31 hari.</p>
    @endunless
</section>
