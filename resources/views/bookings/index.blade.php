@extends('layouts.app', ['title' => 'Daftar Forecast'])
@php use App\Support\Format; use App\Enums\BookingStatus; @endphp

@section('content')
<header class="mb-5 flex flex-wrap items-end justify-between gap-4">
    <h1 class="text-2xl font-extrabold">Daftar Forecast — {{ $period->label() }}</h1>
    @can('write')
        <a href="{{ route('bookings.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" />Input Forecast</a>
    @endcan
</header>

<form method="GET" class="card mb-4 flex flex-wrap items-end gap-3 p-4">
    <x-date-range :period="$period" class="w-full" />
    <div>
        <label class="label text-xs" for="status">Status</label>
        <select class="input" id="status" name="status">
            <option value="">Semua (kecuali cancel)</option>
            @foreach (BookingStatus::options() as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="label text-xs" for="sales">Sales</label>
        <select class="input" id="sales" name="sales">
            <option value="">Semua sales</option>
            @foreach ($salesList as $s)
                <option value="{{ $s->id }}" @selected((string) request('sales') === (string) $s->id)>{{ $s->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="min-w-48 flex-1">
        <label class="label text-xs" for="q">Cari company</label>
        <input class="input" id="q" name="q" value="{{ request('q') }}" placeholder="Nama company / event">
    </div>
    <button class="btn bg-ink text-white hover:bg-black">Filter</button>
</form>

<div class="card overflow-x-auto">
    <table class="table-base min-w-[1000px]">
        <thead>
            <tr>
                <th scope="col">Tanggal</th><th scope="col">Company</th><th scope="col">Akomodasi</th><th scope="col">Banquet</th>
                <th scope="col" class="text-right">Est. Revenue</th><th scope="col">Status</th><th scope="col">Sales</th><th scope="col" class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bookings as $b)
                <tr class="hover:bg-ground/60">
                    <td class="whitespace-nowrap">{{ $b->firstDate() ? \Carbon\Carbon::parse($b->firstDate())->translatedFormat('j M Y') : '-' }}</td>
                    <td><a href="{{ route('bookings.show', $b) }}" class="font-bold text-ink hover:text-brand">{{ $b->company_name }}</a>
                        <div class="text-xs text-muted">{{ $b->segment?->name }}</div></td>
                    <td class="text-xs">
                        @foreach ($b->rooms as $r){{ $r->rooms }} kmr × {{ $r->nights() }} mlm<br>@endforeach
                    </td>
                    <td class="text-xs">
                        @foreach ($b->events as $e){{ $e->event_date->translatedFormat('j M') }} · {{ $e->meetingRooms->pluck('name')->join(', ') }} · {{ $e->pax }} pax<br>@endforeach
                    </td>
                    <td class="text-right font-bold whitespace-nowrap">{{ Format::rupiah($b->totalRevenue()) }}</td>
                    <td>
                        @if (auth()->user()->can('update', $b) && $b->status !== BookingStatus::Cancel)
                            <div x-data="{ open: false, cancel: false, pos: '', toggle() { const r = this.$refs.btn.getBoundingClientRect(); const left = Math.min(r.left, window.innerWidth - 236); this.pos = `top:${r.bottom + 4}px;left:${Math.max(8, left)}px`; this.open = !this.open; this.cancel = false; } }"
                                 @keydown.escape.window="open = false; cancel = false" @scroll.window="open = false" @resize.window="open = false">
                                <button type="button" x-ref="btn" @click="toggle()" :aria-expanded="open" aria-haspopup="true"
                                        class="badge {{ $b->status->badgeClass() }} gap-1 hover:ring-2 hover:ring-brand/30" title="Ganti status cepat">
                                    {{ $b->status->label() }} <span aria-hidden="true">▾</span>
                                </button>
                                {{-- Dipindah ke <body>: efek blur kaca membuat posisi fixed ikut kartu. --}}
                                <template x-teleport="body">
                                <div x-show="open" x-cloak x-transition.opacity class="status-menu card fixed z-50 w-56 p-2 shadow-xl" :style="pos" role="menu"
                                     @click.outside="if (! $refs.btn.contains($event.target)) { open = false; cancel = false }">
                                    <div x-show="!cancel" class="space-y-0.5">
                                        @foreach (BookingStatus::cases() as $st)
                                            @if ($st === BookingStatus::Cancel)
                                                <button type="button" @click="cancel = true; $nextTick(() => $refs.reason{{ $b->id }}.focus())" role="menuitem"
                                                        class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-left text-sm font-semibold text-red-700 hover:bg-red-50">Cancel…</button>
                                            @else
                                                <form method="POST" action="{{ route('bookings.status', $b) }}">
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="status" value="{{ $st->value }}">
                                                    <button @class(['flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-left text-sm font-semibold hover:bg-ground', 'bg-ground' => $st === $b->status]) role="menuitemradio" aria-checked="{{ $st === $b->status ? 'true' : 'false' }}" @disabled($st === $b->status)>
                                                        <span class="badge {{ $st->badgeClass() }} px-2 py-0.5">{{ $st->label() }}</span>
                                                        @if ($st === $b->status)<x-icon name="check" class="ml-auto size-4 text-brand" />@endif
                                                    </button>
                                                </form>
                                            @endif
                                        @endforeach
                                    </div>
                                    <form x-show="cancel" x-cloak method="POST" action="{{ route('bookings.status', $b) }}" class="space-y-2 p-1">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="cancel">
                                        <label class="label text-xs" for="reason-{{ $b->id }}">Alasan cancel</label>
                                        <input class="input" id="reason-{{ $b->id }}" name="cancel_reason" x-ref="reason{{ $b->id }}" required maxlength="255" placeholder="Wajib diisi">
                                        <div class="flex gap-2">
                                            <button class="btn-danger min-h-9 flex-1 px-3 text-xs">Cancel booking</button>
                                            <button type="button" class="btn-secondary min-h-9 px-3 text-xs" @click="cancel = false">Kembali</button>
                                        </div>
                                    </form>
                                </div>
                                </template>
                            </div>
                        @else
                            <span class="badge {{ $b->status->badgeClass() }}">{{ $b->status->label() }}</span>
                        @endif
                    </td>
                    <td>{{ $b->sales?->name }}</td>
                    <td class="text-right whitespace-nowrap">
                        @can('update', $b)
                            @if ($b->status !== BookingStatus::Cancel)
                                <a href="{{ route('bookings.edit', $b) }}" class="btn-secondary min-h-9 px-3 text-xs" title="Ubah {{ $b->company_name }}"><x-icon name="edit" class="size-4" />Edit</a>
                            @endif
                        @else
                            <a href="{{ route('bookings.show', $b) }}" class="text-xs font-bold text-brand">Lihat</a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-8 text-center text-muted">Belum ada data di periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $bookings->links() }}</div>
@endsection
