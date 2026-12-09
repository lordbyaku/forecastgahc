@extends('layouts.app', ['title' => $booking->company_name])
@php use App\Support\Format; @endphp

@section('content')
<header class="mb-5 flex flex-wrap items-start justify-between gap-4">
    <div>
        <a href="{{ route('bookings.index') }}" class="text-[13px] font-semibold text-muted hover:text-brand">‹ Daftar Forecast</a>
        <h1 class="mt-1 text-2xl font-extrabold">{{ $booking->company_name }}</h1>
        <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-muted">
            <span class="badge {{ $booking->status->badgeClass() }}">{{ $booking->status->label() }}</span>
            <span>Sales: <b class="text-ink">{{ $booking->sales?->name }}</b></span>
            @if ($booking->segment)<span>· {{ $booking->segment->name }}</span>@endif
            @if ($booking->contact_name)<span>· PIC {{ $booking->contact_name }} {{ $booking->contact_phone }}</span>@endif
        </div>
    </div>
    <div class="flex flex-wrap gap-2">
        @can('update', $booking)
            @if ($booking->status->value !== 'cancel')
                <a href="{{ route('bookings.edit', $booking) }}" class="btn-primary">Edit</a>
            @endif
        @endcan
        @can('delete', $booking)
            <form method="POST" action="{{ route('bookings.destroy', $booking) }}" onsubmit="return confirm('Hapus booking ini? Data masih tersimpan di riwayat.')">
                @csrf @method('DELETE')
                <button class="btn-secondary text-red-700"><x-icon name="trash" class="size-4" />Hapus</button>
            </form>
        @endcan
    </div>
</header>

@if ($booking->status->value === 'cancel')
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
        <b>Dibatalkan</b> {{ $booking->cancelled_at?->translatedFormat('j M Y H:i') }} — {{ $booking->cancel_reason }}
    </div>
@endif

<div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
    <div class="space-y-4">
        <section class="card p-5">
            <h2 class="mb-3 font-bold">Akomodasi</h2>
            @if ($booking->rooms->isEmpty())
                <p class="text-sm text-muted">Tidak ada.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead><tr><th>C/I</th><th>C/O</th><th>Type room</th><th>Room</th><th>Room night</th><th class="text-right">Rate</th><th class="text-right">Est. revenue</th></tr></thead>
                        <tbody>
                            @foreach ($booking->rooms as $r)
                                <tr>
                                    <td>{{ $r->check_in->translatedFormat('j M Y') }}</td><td>{{ $r->check_out->translatedFormat('j M Y') }}</td>
                                    <td>{{ $r->roomType?->name }}</td><td>{{ $r->rooms }}</td><td>{{ $r->room_nights }}</td>
                                    <td class="text-right">{{ Format::rupiah($r->rate) }}</td><td class="text-right font-bold">{{ Format::rupiah($r->revenue) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card p-5">
            <h2 class="mb-3 font-bold">Banquet / Meeting</h2>
            @if ($booking->events->isEmpty())
                <p class="text-sm text-muted">Tidak ada.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead><tr><th>Tanggal</th><th>Jam</th><th>Function</th><th>Venue</th><th>Pax</th><th>Set up</th><th>Meals</th><th class="text-right">Paket</th><th class="text-right">Est. revenue</th></tr></thead>
                        <tbody>
                            @foreach ($booking->events as $e)
                                <tr>
                                    <td class="whitespace-nowrap">{{ $e->event_date->translatedFormat('D, j M Y') }}</td><td>{{ $e->timeRange() }}</td>
                                    <td>{{ $e->functionType?->name }}@if ($e->package)<div class="text-xs text-muted">{{ $e->package->name }}</div>@endif</td>
                                    <td>{{ $e->meetingRooms->pluck('name')->join(', ') }}</td><td>{{ $e->pax }}</td><td>{{ $e->setupStyle?->name }}</td>
                                    <td class="text-xs">{{ collect(['L' => $e->meal_lunch, 'D' => $e->meal_dinner, 'CB' => $e->meal_coffee_break])->filter()->keys()->join(', ') ?: '-' }}</td>
                                    <td class="text-right">{{ Format::rupiah($e->package_rate) }}</td><td class="text-right font-bold">{{ Format::rupiah($e->revenue) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
        @if ($booking->notes)
            <section class="card p-5"><h2 class="mb-2 font-bold">Catatan</h2><p class="text-sm whitespace-pre-line">{{ $booking->notes }}</p></section>
        @endif
    </div>

    <aside class="space-y-4">
        <section class="card bg-sidebar p-5 text-white">
            <div class="text-sm text-[#c5cdd5]">Total estimasi revenue</div>
            <div class="mt-1 text-3xl font-extrabold">{{ Format::rupiah($booking->totalRevenue()) }}</div>
            <div class="mt-1 text-xs text-[#c5cdd5]">Room {{ Format::rupiah($booking->roomRevenue()) }} + Banquet {{ Format::rupiah($booking->banquetRevenue()) }}</div>
            @if ($booking->cut_off_date)<div class="mt-3 text-xs text-[#c5cdd5]">Cut off: {{ $booking->cut_off_date->translatedFormat('j M Y') }}</div>@endif
        </section>

        @can('update', $booking)
            @if ($booking->status->value !== 'cancel')
                <form method="POST" action="{{ route('bookings.cancel', $booking) }}" class="card space-y-3 p-5">
                    @csrf
                    <h2 class="font-bold">Cancel booking</h2>
                    <div>
                        <label class="label" for="cancel_reason">Alasan cancel</label>
                        <input class="input" id="cancel_reason" name="cancel_reason" required maxlength="255" value="{{ old('cancel_reason') }}">
                    </div>
                    <button class="btn-danger w-full" onclick="return confirm('Yakin cancel booking ini?')">Cancel booking</button>
                </form>
            @endif
        @endcan

        <section class="card p-5 text-xs text-muted">
            Dibuat {{ $booking->created_at?->translatedFormat('j M Y H:i') }} · diubah {{ $booking->updated_at?->translatedFormat('j M Y H:i') }}
        </section>
    </aside>
</div>
@endsection
