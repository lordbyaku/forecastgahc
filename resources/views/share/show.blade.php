@extends('layouts.base', ['title' => $link->label])

@section('body')
<div class="mx-auto max-w-[1440px] px-4 py-6 sm:px-8">
    <header class="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-[13px] font-semibold text-muted">
                <span class="badge bg-slate-100 text-slate-700">Read only</span> Grand Artos Hotel · {{ $link->label }}
            </div>
            <h1 class="mt-1 text-2xl font-extrabold">
                {{ $link->show_dashboard ? 'Dashboard Forecast — '.$period->label() : 'Ketersediaan Meeting Room' }}
            </h1>
        </div>
    </header>

    @if ($link->show_dashboard)
        @include('partials.dashboard-filter', ['action' => route('share.show', $token)])
        @if ($link->show_availability)
            @include('partials.dashboard-body', ['gridAction' => route('share.show', $token), 'gridExtra' => $period->query('start', 'end') + ['basis' => $basis]])
        @else
            @include('partials.dashboard-body', ['gridAction' => null])
        @endif
    @else
        @include('partials.availability-grid', ['action' => route('share.show', $token)])
    @endif

    <p class="mt-6 text-center text-xs text-muted">Halaman ini hanya untuk dilihat. Data diperbarui otomatis dari aplikasi Forecast Sales.</p>
</div>
@endsection
