@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
<header class="mb-5 flex flex-wrap items-end justify-between gap-4">
    <div>
        <div class="text-[13px] font-semibold text-muted">Sales &amp; Marketing Department</div>
        <h1 class="mt-1 text-2xl font-extrabold sm:text-[28px]">Dashboard Forecast — {{ $summary['from']->translatedFormat('F Y') }}</h1>
    </div>
    <div class="flex flex-wrap items-end gap-2">
        <form method="GET" action="{{ route('dashboard') }}" class="flex items-end gap-2">
            <div>
                <label for="period" class="label text-xs">Bulan</label>
                <input type="month" id="period" name="period" value="{{ sprintf('%04d-%02d', $year, $month) }}" class="input" onchange="this.form.submit()">
            </div>
        </form>
        @can('write')
            <a href="{{ route('bookings.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" />Input Forecast</a>
        @endcan
    </div>
</header>

@include('partials.dashboard-body', ['gridAction' => route('dashboard'), 'gridExtra' => ['period' => sprintf('%04d-%02d', $year, $month)]])
@endsection
