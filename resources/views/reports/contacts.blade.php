@extends('layouts.app', ['title' => 'Report Kontak PIC'])
@php use Carbon\Carbon; @endphp

@section('content')
<header class="mb-5 flex flex-wrap items-end justify-between gap-4">
    <div>
        <div class="text-[13px] font-semibold text-muted"><a href="{{ route('reports.index', $period->query()) }}" class="hover:text-brand">Laporan</a></div>
        <h1 class="mt-1 text-2xl font-extrabold">Kontak PIC — {{ $period->label() }}</h1>
        <p class="mt-1 text-sm text-muted">{{ count($rows) }} kontak dari booking yang punya tanggal menginap/acara di periode ini.</p>
    </div>
    <a class="btn-secondary" href="{{ route('reports.contacts.export', request()->query() + $period->query()) }}"><x-icon name="download" class="size-4" />Excel</a>
</header>

<form method="GET" class="card mb-4 flex flex-wrap items-end gap-3 p-4">
    <x-date-range :period="$period" class="w-full" />
    <div>
        <label class="label text-xs" for="status">Status</label>
        <select class="input" id="status" name="status">
            <option value="">Semua status</option>
            @foreach ($statuses as $value => $label)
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
        <label class="label text-xs" for="q">Cari</label>
        <input class="input" id="q" name="q" value="{{ request('q') }}" placeholder="Company, PIC, atau nomor">
    </div>
    <button class="btn-primary">Tampilkan</button>
</form>

<div class="card overflow-x-auto">
    <table class="table-base min-w-[860px]">
        <thead>
            <tr>
                <th scope="col" class="w-10">No</th><th scope="col">Nama Company</th><th scope="col">PIC</th><th scope="col">No. Telepon PIC</th>
                <th scope="col">Segment</th><th scope="col">Sales</th><th scope="col" class="text-right">Booking</th><th scope="col">Terakhir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td class="text-muted">{{ $loop->iteration }}</td>
                    <td><a href="{{ route('bookings.show', $r['booking_id']) }}" class="font-bold hover:text-brand">{{ $r['company'] }}</a></td>
                    <td>{{ $r['pic'] ?: '–' }}</td>
                    <td class="whitespace-nowrap">
                        @if ($r['phone'])
                            @php $wa = preg_replace('/^0/', '62', preg_replace('/\D/', '', $r['phone'])); @endphp
                            <a href="tel:{{ preg_replace('/[^\d+]/', '', $r['phone']) }}" class="font-semibold hover:text-brand">{{ $r['phone'] }}</a>
                            @if (strlen($wa) >= 9)
                                <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener noreferrer" class="ml-1 text-xs font-bold text-brand">WA</a>
                            @endif
                        @else
                            <span class="text-muted">–</span>
                        @endif
                    </td>
                    <td class="text-sm">{{ $r['segment'] ?? '–' }}</td>
                    <td class="text-sm">{{ $r['sales'] ?: '–' }}</td>
                    <td class="text-right">{{ $r['bookings'] }}</td>
                    <td class="whitespace-nowrap text-sm">
                        {{ $r['last_date'] ? Carbon::parse($r['last_date'])->translatedFormat('j M Y') : '–' }}
                        <span class="badge ml-1 {{ $r['last_status']->badgeClass() }}">{{ $r['last_status']->label() }}</span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-8 text-center text-muted">Tidak ada kontak di periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
