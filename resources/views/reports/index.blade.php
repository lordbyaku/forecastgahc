@extends('layouts.app', ['title' => 'Laporan & Export'])

@section('content')
<h1 class="mb-2 text-2xl font-extrabold">Laporan &amp; Export Excel</h1>
<p class="mb-5 text-sm text-muted">Pilih periode sekali, lalu klik download pada laporan yang dibutuhkan. Booking ikut bila ada malam menginap atau acara di periode tersebut.</p>

<form method="GET" class="card mb-5 flex flex-wrap items-end gap-3 p-4">
    <x-date-range :period="$period" />
    <button class="btn-secondary">Terapkan periode</button>
</form>

<div class="grid grid-cols-[repeat(auto-fit,minmax(280px,1fr))] gap-4">
    <section class="card flex flex-col gap-3 p-5">
        <h2 class="font-extrabold">Forecast</h2>
        <p class="text-xs text-muted">Kolom sama seperti file Excel forecast lama (akomodasi + banquet), semua status kecuali cancel.</p>
        <a class="btn-primary mt-auto" href="{{ route('reports.bookings', $period->query()) }}"><x-icon name="download" class="size-4" />Download .xlsx</a>
    </section>
    <section class="card flex flex-col gap-3 p-5">
        <h2 class="font-extrabold">Cancel list</h2>
        <p class="text-xs text-muted">Booking yang dibatalkan beserta alasannya.</p>
        <a class="btn-primary mt-auto" href="{{ route('reports.bookings', $period->query() + ['cancel' => 1]) }}"><x-icon name="download" class="size-4" />Download .xlsx</a>
    </section>
    <section class="card flex flex-col gap-3 p-5">
        <h2 class="font-extrabold">Kontak PIC</h2>
        <p class="text-xs text-muted">Nama company, PIC, dan nomor telepon PIC dari booking di periode ini.</p>
        <div class="mt-auto flex flex-wrap gap-2">
            <a class="btn-secondary" href="{{ route('reports.contacts', $period->query()) }}">Lihat</a>
            <a class="btn-primary" href="{{ route('reports.contacts.export', $period->query()) }}"><x-icon name="download" class="size-4" />Download .xlsx</a>
        </div>
    </section>
    <section class="card flex flex-col gap-3 p-5">
        <h2 class="font-extrabold">Segment &amp; Sales Performance</h2>
        <p class="text-xs text-muted">Pendapatan per segment dan per sales, beserta sumbernya.</p>
        <div class="mt-auto flex flex-wrap gap-2">
            <a class="btn-secondary" href="{{ route('segments.index', $period->query()) }}">Lihat</a>
            <a class="btn-primary" href="{{ route('segments.export', $period->query()) }}"><x-icon name="download" class="size-4" />Download .xlsx</a>
        </div>
    </section>
    @can('manage-revenue')
        <section class="card flex flex-col gap-3 p-5">
            <h2 class="font-extrabold">Forecast revenue room</h2>
            <p class="text-xs text-muted">Per tanggal: room sold, occupancy, ARR, RevPAR, revenue.</p>
            <a class="btn-primary mt-auto" href="{{ route('reports.revenue', $period->query()) }}"><x-icon name="download" class="size-4" />Download .xlsx</a>
        </section>
    @endcan
</div>
@endsection
