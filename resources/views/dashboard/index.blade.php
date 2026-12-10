@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
<header class="mb-5 flex flex-wrap items-end justify-between gap-4">
    <div>
        <div class="text-[13px] font-semibold text-muted">Sales &amp; Marketing Department</div>
        <h1 class="mt-1 text-2xl font-extrabold sm:text-[28px]">Dashboard Forecast — {{ $period->label() }}</h1>
    </div>
    @can('write')
        <a href="{{ route('bookings.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" />Input Forecast</a>
    @endcan
</header>

@include('partials.dashboard-filter', ['action' => route('dashboard')])
@include('partials.dashboard-body', ['gridAction' => route('dashboard'), 'gridExtra' => $period->query('start', 'end') + ['basis' => $basis]])
@endsection
