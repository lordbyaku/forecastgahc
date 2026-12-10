@extends('layouts.base')

@php
    $user = auth()->user();
    $menu = [
        ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard', 'show' => true],
        ['route' => 'bookings.create', 'match' => 'bookings.create', 'label' => 'Input Forecast', 'icon' => 'plus', 'show' => $user->canWrite()],
        ['route' => 'bookings.index', 'match' => 'bookings.index|bookings.show|bookings.edit', 'label' => 'Daftar Forecast', 'icon' => 'list', 'show' => true],
        ['route' => 'availability.index', 'match' => 'availability.*', 'label' => 'Meeting Room', 'icon' => 'calendar', 'show' => true],
        ['route' => 'revenue.index', 'match' => 'revenue.*', 'label' => 'Revenue Room (VHP)', 'icon' => 'money', 'show' => Gate::allows('manage-revenue')],
        ['route' => 'budget.index', 'match' => 'budget.*', 'label' => 'Forecast vs Budget', 'icon' => 'target', 'show' => true],
        ['route' => 'segments.index', 'match' => 'segments.*', 'label' => 'Report by Segment', 'icon' => 'pie', 'show' => true],
        ['route' => 'reports.index', 'match' => 'reports.*', 'label' => 'Laporan & Export', 'icon' => 'report', 'show' => true],
        ['route' => 'master.index', 'match' => 'master.*', 'label' => 'Master Data', 'icon' => 'database', 'show' => Gate::allows('manage-master')],
        ['route' => 'users.index', 'match' => 'users.*', 'label' => 'Pengguna', 'icon' => 'users', 'show' => Gate::allows('manage-users')],
        ['route' => 'share-links.index', 'match' => 'share-links.*', 'label' => 'Share Read-only', 'icon' => 'share', 'show' => Gate::allows('manage-share')],
        ['route' => 'guide', 'match' => 'guide', 'label' => 'Panduan', 'icon' => 'help', 'show' => true],
        ['route' => 'logs.index', 'match' => 'logs.*', 'label' => 'Riwayat Perubahan', 'icon' => 'history', 'show' => Gate::allows('view-logs')],
    ];
@endphp

@section('body')
<div x-data class="flex min-h-screen">
    {{-- Latar gelap saat menu dibuka di HP --}}
    <div x-cloak x-show="$store.sidebar.mobileOpen" @click="$store.sidebar.mobileOpen = false" class="fixed inset-0 z-30 bg-black/40 lg:hidden"></div>

    <aside
        :class="[$store.sidebar.collapsed ? 'lg:w-[76px]' : 'lg:w-64', $store.sidebar.mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0']"
        class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-sidebar text-[#e6eaee] transition-all duration-200 lg:sticky lg:top-0 lg:h-screen"
        aria-label="Menu utama">
        <div class="flex items-center gap-3 px-4 pt-6 pb-5">
            <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand font-extrabold text-white">GA</div>
            <div x-show="!$store.sidebar.collapsed" class="min-w-0 lg:block">
                <div class="truncate text-[15px] font-bold">Forecast Sales</div>
                <div class="truncate text-xs text-[#a9b3bd]">Grand Artos Hotel</div>
            </div>
            <button type="button" class="ml-auto rounded-lg p-2 text-[#c5cdd5] hover:bg-white/10 lg:hidden" @click="$store.sidebar.mobileOpen = false" aria-label="Tutup menu">
                <x-icon name="x" />
            </button>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3">
            @foreach ($menu as $item)
                @continue(! $item['show'])
                @php $active = request()->routeIs(...explode('|', $item['match'])); @endphp
                <a href="{{ route($item['route']) }}"
                   title="{{ $item['label'] }}"
                   @class(['flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold transition', 'bg-white/10 text-white' => $active, 'text-[#c5cdd5] hover:bg-white/5 hover:text-white' => ! $active])
                   @if ($active) aria-current="page" @endif>
                    <x-icon :name="$item['icon']" class="size-5 shrink-0" />
                    <span x-show="!$store.sidebar.collapsed" class="truncate">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="border-t border-[#2c3844] p-3">
            <div x-show="!$store.sidebar.collapsed" class="px-3 pb-2 text-xs text-[#a9b3bd]">
                Login sebagai<br><span class="font-semibold text-white">{{ $user->name }}</span> · {{ $user->role->label() }}
                <div class="mt-1 text-[11px] text-[#8a95a1]">v{{ config('app.version') }}</div>
            </div>
            @can('manage-theme')
                @php
                    $themeNow = \App\Models\Setting::theme();
                    $swatches = ['glass' => 'linear-gradient(135deg,#7c3aed,#ec4899,#f97316)', 'glass-solid' => '#0f5e66', 'classic' => '#f4f7f7'];
                @endphp
                <div class="relative" x-data="{ open: false }" @keydown.escape="open = false" @click.outside="open = false">
                    <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="true" title="Tema tampilan untuk semua pengguna"
                            class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-semibold text-[#c5cdd5] hover:bg-white/5 hover:text-white">
                        <x-icon name="palette" class="size-5 shrink-0" />
                        <span x-show="!$store.sidebar.collapsed">Tema: {{ \App\Models\Setting::THEMES[$themeNow] }}</span>
                    </button>
                    <div x-show="open" x-cloak x-transition.opacity role="menu" aria-label="Pilih tema untuk semua pengguna"
                         class="theme-menu absolute bottom-full left-0 z-50 mb-2 w-60 rounded-xl border border-white/15 bg-[#1b2530] p-1.5 shadow-2xl">
                        <div class="px-3 pb-1.5 pt-1 text-[11px] font-semibold text-[#a9b3bd]">Berlaku untuk semua pengguna</div>
                        @foreach (\App\Models\Setting::THEMES as $value => $label)
                            <form method="POST" action="{{ route('theme.update') }}">
                                @csrf @method('PUT')
                                <input type="hidden" name="theme" value="{{ $value }}">
                                <button role="menuitemradio" aria-checked="{{ $themeNow === $value ? 'true' : 'false' }}"
                                        @class(['flex min-h-10 w-full items-center gap-3 rounded-lg px-3 text-left text-sm font-semibold text-[#e6eaee] hover:bg-white/10', 'bg-white/10' => $themeNow === $value])>
                                    <span class="size-4 shrink-0 rounded-full border border-white/40" style="background: {{ $swatches[$value] }}"></span>
                                    <span class="flex-1">{{ $label }}</span>
                                    @if ($themeNow === $value)<span aria-hidden="true">✓</span>@endif
                                </button>
                            </form>
                        @endforeach
                    </div>
                </div>
            @endcan
            <a href="{{ route('profile.pin') }}" title="Ganti PIN" class="flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold text-[#c5cdd5] hover:bg-white/5 hover:text-white">
                <x-icon name="key" class="size-5 shrink-0" /><span x-show="!$store.sidebar.collapsed">Ganti PIN</span>
            </a>
            <form method="POST" action="{{ route('logout') }}" @submit="window.clearTrisnaHistory?.()">
                @csrf
                <button type="submit" title="Keluar" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-semibold text-[#c5cdd5] hover:bg-white/5 hover:text-white">
                    <x-icon name="logout" class="size-5 shrink-0" /><span x-show="!$store.sidebar.collapsed">Keluar</span>
                </button>
            </form>
            <button type="button" @click="$store.sidebar.toggle()"
                    class="mt-1 hidden min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-semibold text-[#c5cdd5] hover:bg-white/5 hover:text-white lg:flex"
                    :aria-label="$store.sidebar.collapsed ? 'Perlebar menu' : 'Perkecil menu'">
                <x-icon x-show="!$store.sidebar.collapsed" name="chevrons-left" class="size-5 shrink-0" />
                <x-icon x-cloak x-show="$store.sidebar.collapsed" name="chevrons-right" class="size-5 shrink-0" />
                <span x-show="!$store.sidebar.collapsed">Perkecil menu</span>
            </button>
        </div>
    </aside>

    <div class="min-w-0 flex-1">
        <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-line bg-white/90 px-4 py-3 backdrop-blur lg:hidden">
            <button type="button" class="rounded-lg p-2 hover:bg-ground" @click="$store.sidebar.mobileOpen = true" aria-label="Buka menu">
                <x-icon name="menu" />
            </button>
            <div class="font-bold">Forecast Sales</div>
        </header>

        <main class="mx-auto max-w-[1440px] px-4 py-6 sm:px-6 lg:px-8">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
@include('partials.trisna')
@endsection
