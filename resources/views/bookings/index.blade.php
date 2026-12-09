@extends('layouts.app', ['title' => 'Daftar Forecast'])
@php use App\Support\Format; use App\Enums\BookingStatus; @endphp

@section('content')
<header class="mb-5 flex flex-wrap items-end justify-between gap-4">
    <h1 class="text-2xl font-extrabold">Daftar Forecast — {{ $month->translatedFormat('F Y') }}</h1>
    @can('write')
        <a href="{{ route('bookings.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" />Input Forecast</a>
    @endcan
</header>

<form method="GET" class="card mb-4 flex flex-wrap items-end gap-3 p-4">
    <div>
        <label class="label text-xs" for="period">Bulan</label>
        <input class="input" type="month" id="period" name="period" value="{{ $month->format('Y-m') }}">
    </div>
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
    <table class="table-base min-w-[900px]">
        <thead>
            <tr>
                <th scope="col">Tanggal</th><th scope="col">Company</th><th scope="col">Akomodasi</th><th scope="col">Banquet</th>
                <th scope="col" class="text-right">Est. Revenue</th><th scope="col">Status</th><th scope="col">Sales</th>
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
                    <td><span class="badge {{ $b->status->badgeClass() }}">{{ $b->status->label() }}</span></td>
                    <td>{{ $b->sales?->name }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-muted">Belum ada data di bulan ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $bookings->links() }}</div>
@endsection
