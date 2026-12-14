@extends('layouts.base')

@php
    $user = auth()->user();
    $menu = [
        ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard', 'show' => true],
        ['route' => 'bookings.create', 'match' => 'bookings.create', 'label' => 'Input Forecast', 'icon' => 'plus', 'show' => $user->canWrite()],
        ['route' => 'bookings.index', 'match' => 'bookings.index|bookings.show|bookings.edit', 'label' => 'Daftar Forecast', 'icon' => 'list', 'show' => true],
        ['route' => 'availability.index', 'match' => 'availability.*', 'label' => 'Meeting Room', 'icon' => 'calendar', 'show' => true],
        ['route' => 'revenue.index', 'match' => 'revenue.*', 'label' => 'Forecast Revenue Room', 'icon' => 'money', 'show' => Gate::allows('manage-revenue')],
        ['route' => 'budget.index', 'match' => 'budget.*', 'label' => 'Forecast vs Budget', 'icon' => 'target', 'show' => true],
        ['route' => 'segments.index', 'match' => 'segments.*', 'label' => 'Report by Segment', 'icon' => 'pie', 'show' => true],
        ['route' => 'reports.index', 'match' => 'reports.*', 'label' => 'Laporan & Export', 'icon' => 'report', 'show' => true],
        ['route' => 'master.index', 'match' => 'master.*|settings.*', 'label' => 'Master Data', 'icon' => 'database', 'show' => Gate::allows('manage-master')],
        ['route' => 'users.index', 'match' => 'users.*', 'label' => 'Pengguna', 'icon' => 'users', 'show' => Gate::allows('manage-users')],
        ['route' => 'share-links.index', 'match' => 'share-links.*', 'label' => 'Share Read-only', 'icon' => 'share', 'show' => Gate::allows('manage-share')],
        ['route' => 'guide', 'match' => 'guide', 'label' => 'Panduan', 'icon' => 'help', 'show' => true],
        ['route' => 'logs.index', 'match' => 'logs.*', 'label' => 'Riwayat Perubahan', 'icon' => 'history', 'show' => Gate::allows('view-logs')],
    ];
    // Menu bawah di HP: 4 menu utama + tombol Menu (burger) yang membuka semua menu.
    $tabs = array_values(array_filter([
        ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard'],
        ['route' => 'bookings.index', 'match' => 'bookings.index|bookings.show|bookings.edit', 'label' => 'Forecast', 'icon' => 'list'],
        $user->canWrite() ? ['route' => 'bookings.create', 'match' => 'bookings.create', 'label' => 'Input', 'icon' => 'plus', 'primary' => true] : null,
        ['route' => 'availability.index', 'match' => 'availability.*', 'label' => 'Ruang', 'icon' => 'calendar'],
        $user->canWrite() ? null : ['route' => 'segments.index', 'match' => 'segments.*', 'label' => 'Segment', 'icon' => 'pie'],
    ]));
    $inTabs = collect($tabs)->contains(fn ($t) => request()->routeIs(...explode('|', $t['match'])));
@endphp

@section('body')
<div x-data class="flex min-h-screen">
    {{-- Latar gelap saat menu dibuka di HP --}}
    <div x-cloak x-show="$store.sidebar.mobileOpen" x-transition.opacity @click="$store.sidebar.mobileOpen = false" class="fixed inset-0 z-[55] bg-black/50 lg:hidden"></div>

    {{-- Desktop: sidebar kiri. HP: lembar menu dari bawah (dibuka tombol Menu di menu bawah). --}}
    <aside id="menu-utama"
        :class="$store.sidebar.collapsed ? 'lg:w-[76px]' : 'lg:w-64'"
        :style="$store.sidebar.mobileOpen ? { translate: '0 0', visibility: 'visible' } : {}"
        @keydown.escape.window="$store.sidebar.mobileOpen = false"
        class="fixed inset-x-0 bottom-0 z-[60] flex max-h-[88dvh] flex-col rounded-t-3xl max-lg:invisible max-lg:translate-y-full bg-sidebar pb-[env(safe-area-inset-bottom)] text-[#e6eaee] transition-all duration-200 max-lg:overflow-y-auto lg:sticky lg:z-40 lg:inset-auto lg:top-0 lg:h-screen lg:max-h-none lg:rounded-none lg:pb-0"
        aria-label="Menu utama">
        <div class="mx-auto mt-2.5 h-1.5 w-10 shrink-0 rounded-full bg-white/30 lg:hidden" aria-hidden="true"></div>
        {{-- Desktop: tombol bulat di tepi kanan sidebar untuk memperkecil/memperlebar menu --}}
        <button type="button" @click="$store.sidebar.toggle()"
                class="sidebar-toggle absolute top-7 -right-3.5 z-10 hidden size-7 items-center justify-center rounded-full border-2 border-white/70 bg-brand text-white shadow-lg hover:brightness-110 lg:flex"
                :aria-label="$store.sidebar.collapsed ? 'Perlebar menu' : 'Perkecil menu'"
                :title="$store.sidebar.collapsed ? 'Perlebar menu' : 'Perkecil menu'">
            <x-icon x-show="!$store.sidebar.collapsed" name="chevrons-left" class="size-4" />
            <x-icon x-cloak x-show="$store.sidebar.collapsed" name="chevrons-right" class="size-4" />
        </button>
        <div class="flex items-center gap-3 px-4 pt-4 pb-4 lg:pt-6 lg:pb-5">
            <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand font-extrabold text-white">GA</div>
            <div x-show="!$store.sidebar.compact" class="min-w-0 lg:block">
                <div class="truncate text-[15px] font-bold">Forecast Sales</div>
                <div class="truncate text-xs text-[#a9b3bd]">Grand Artos Hotel</div>
            </div>
            <button type="button" class="ml-auto rounded-lg p-2 text-[#c5cdd5] hover:bg-white/10 lg:hidden" @click="$store.sidebar.mobileOpen = false" aria-label="Tutup menu">
                <x-icon name="x" />
            </button>
        </div>

        <nav class="grid grid-cols-2 gap-1 px-3 lg:block lg:flex-1 lg:space-y-1 lg:overflow-y-auto">
            @foreach ($menu as $item)
                @continue(! $item['show'])
                @php $active = request()->routeIs(...explode('|', $item['match'])); @endphp
                <a href="{{ route($item['route']) }}"
                   title="{{ $item['label'] }}"
                   @class(['flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold transition', 'bg-white/10 text-white' => $active, 'text-[#c5cdd5] hover:bg-white/5 hover:text-white' => ! $active])
                   @if ($active) aria-current="page" @endif>
                    <x-icon :name="$item['icon']" class="size-5 shrink-0" />
                    <span x-show="!$store.sidebar.compact" class="leading-tight lg:truncate">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="border-t border-[#2c3844] p-3">
            <div x-show="!$store.sidebar.compact" class="px-3 pb-2 text-xs text-[#a9b3bd]">
                Login sebagai<br><span class="font-semibold text-white">{{ $user->name }}</span> · {{ $user->role->label() }}
                <div class="mt-1 text-[11px] text-[#8a95a1]">v{{ config('app.version') }}</div>
            </div>
            @can('manage-theme')
                @php
                    $themeNow = \App\Models\Setting::theme();
                    $swatches = ['glass' => 'linear-gradient(135deg,#7c3aed,#ec4899,#f97316)', 'glass-solid' => '#0f5e66', 'glass-navy' => 'linear-gradient(135deg,#0b1d4a 55%,#d4af37 55%)', 'classic' => '#f4f7f7'];
                @endphp
                <div class="relative" x-data="{ open: false }" @keydown.escape="open = false" @click.outside="open = false">
                    <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="true" title="Tema tampilan untuk semua pengguna"
                            class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-semibold text-[#c5cdd5] hover:bg-white/5 hover:text-white">
                        <x-icon name="palette" class="size-5 shrink-0" />
                        <span x-show="!$store.sidebar.compact">Tema: {{ \App\Models\Setting::THEMES[$themeNow] }}</span>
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
                <x-icon name="key" class="size-5 shrink-0" /><span x-show="!$store.sidebar.compact">Ganti PIN</span>
            </a>
            <form method="POST" action="{{ route('logout') }}" @submit="window.clearTrisnaHistory?.()">
                @csrf
                <button type="submit" title="Keluar" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-semibold text-[#c5cdd5] hover:bg-white/5 hover:text-white">
                    <x-icon name="logout" class="size-5 shrink-0" /><span x-show="!$store.sidebar.compact">Keluar</span>
                </button>
            </form>
            <button type="button" @click="$store.sidebar.toggle()"
                    class="mt-1 hidden min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-semibold text-[#c5cdd5] hover:bg-white/5 hover:text-white lg:flex"
                    :aria-label="$store.sidebar.collapsed ? 'Perlebar menu' : 'Perkecil menu'">
                <x-icon x-show="!$store.sidebar.compact" name="chevrons-left" class="size-5 shrink-0" />
                <x-icon x-cloak x-show="$store.sidebar.compact" name="chevrons-right" class="size-5 shrink-0" />
                <span x-show="!$store.sidebar.compact">Perkecil menu</span>
            </button>
        </div>
    </aside>

    <div class="min-w-0 flex-1">
        <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-line bg-white/90 px-4 py-2.5 backdrop-blur lg:hidden">
            <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand text-sm font-extrabold text-white">GA</div>
            <div class="min-w-0 flex-1 truncate font-bold">{{ $title ?? 'Forecast Sales' }}</div>
        </header>

        <main class="mx-auto max-w-[1440px] px-4 pt-6 pb-28 sm:px-6 lg:px-8 lg:pb-6">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
{{-- Menu bawah (HP & tablet) --}}
<nav x-data class="mobile-tabbar fixed inset-x-0 bottom-0 z-30 border-t border-white/10 bg-sidebar pb-[env(safe-area-inset-bottom)] text-[#c5cdd5] lg:hidden" aria-label="Menu bawah">
    <div class="mx-auto grid max-w-lg grid-cols-5">
        @foreach ($tabs as $tab)
            @php $active = request()->routeIs(...explode('|', $tab['match'])); @endphp
            <a href="{{ route($tab['route']) }}" @if ($active) aria-current="page" @endif
               @class(['flex min-h-16 flex-col items-center justify-center gap-1 text-[11px] font-semibold', 'text-white' => $active, 'hover:text-white' => ! $active])>
                @if ($tab['primary'] ?? false)
                    <span class="tab-primary flex size-10 items-center justify-center rounded-2xl bg-brand text-white shadow-lg"><x-icon :name="$tab['icon']" class="size-5" /></span>
                @else
                    <span @class(['flex h-7 w-12 items-center justify-center rounded-full', 'tab-active bg-white/15' => $active])><x-icon :name="$tab['icon']" class="size-5" /></span>
                @endif
                <span>{{ $tab['label'] }}</span>
            </a>
        @endforeach
        <button type="button" @click="$store.sidebar.mobileOpen = !$store.sidebar.mobileOpen"
                :aria-expanded="$store.sidebar.mobileOpen" aria-controls="menu-utama"
                @class(['flex min-h-16 flex-col items-center justify-center gap-1 text-[11px] font-semibold', 'text-white' => ! $inTabs, 'hover:text-white' => $inTabs])>
            <span @class(['flex h-7 w-12 items-center justify-center rounded-full', 'tab-active bg-white/15' => ! $inTabs])>
                <x-icon x-show="!$store.sidebar.mobileOpen" name="menu" class="size-5" />
                <x-icon x-cloak x-show="$store.sidebar.mobileOpen" name="x" class="size-5" />
            </span>
            <span>Menu</span>
        </button>
    </div>
</nav>
@include('partials.trisna')
@endsection
