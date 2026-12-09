@extends('layouts.app', ['title' => 'Laporan & Export'])

@section('content')
<h1 class="mb-5 text-2xl font-extrabold">Laporan &amp; Export Excel</h1>
<div class="grid grid-cols-[repeat(auto-fit,minmax(300px,1fr))] gap-4">
    <form method="GET" action="{{ route('reports.bookings') }}" class="card space-y-3 p-5">
        <h2 class="font-extrabold">Forecast per bulan</h2>
        <p class="text-xs text-muted">Kolom sama seperti file Excel forecast lama (akomodasi + banquet), semua status kecuali cancel.</p>
        <div><label class="label" for="p1">Bulan</label><input class="input" type="month" id="p1" name="period" value="{{ now()->format('Y-m') }}"></div>
        <button class="btn-primary"><x-icon name="download" class="size-4" />Download .xlsx</button>
    </form>
    <form method="GET" action="{{ route('reports.bookings') }}" class="card space-y-3 p-5">
        <input type="hidden" name="cancel" value="1">
        <h2 class="font-extrabold">Cancel list per bulan</h2>
        <p class="text-xs text-muted">Booking yang dibatalkan beserta alasannya.</p>
        <div><label class="label" for="p2">Bulan</label><input class="input" type="month" id="p2" name="period" value="{{ now()->format('Y-m') }}"></div>
        <button class="btn-primary"><x-icon name="download" class="size-4" />Download .xlsx</button>
    </form>
    @can('manage-revenue')
        <form method="GET" action="{{ route('reports.revenue') }}" class="card space-y-3 p-5">
            <h2 class="font-extrabold">Revenue room VHP</h2>
            <p class="text-xs text-muted">Actual harian: room sold, occupancy, ARR, RevPAR, revenue.</p>
            <div><label class="label" for="p3">Bulan</label><input class="input" type="month" id="p3" name="period" value="{{ now()->format('Y-m') }}"></div>
            <button class="btn-primary"><x-icon name="download" class="size-4" />Download .xlsx</button>
        </form>
    @endcan
</div>
@endsection
