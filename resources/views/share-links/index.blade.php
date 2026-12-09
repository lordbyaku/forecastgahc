@extends('layouts.app', ['title' => 'Share Read-only'])

@section('content')
<h1 class="text-2xl font-extrabold">Share Read-only</h1>
<p class="mt-1 mb-5 max-w-3xl text-sm text-muted">Buat link untuk dibagikan ke GM, Owner, atau departemen lain. Penerima bisa melihat dashboard dan/atau ketersediaan ruang meeting <b>tanpa login</b> dan tanpa bisa mengubah data. Untuk akses dengan login, buat pengguna dengan role <b>Viewer</b>.</p>

<div class="flex flex-wrap items-start gap-5">
    <section class="card min-w-0 flex-[999_1_640px] p-5">
        <div class="overflow-x-auto">
            <table class="table-base min-w-[700px]">
                <thead><tr><th>Label</th><th>Isi</th><th>Berlaku</th><th>Dibuka</th><th>Link</th><th></th></tr></thead>
                <tbody>
                    @forelse ($links as $l)
                        <tr @class(['opacity-60' => ! $l->isValid()])>
                            <td class="font-bold">{{ $l->label }}<div class="text-xs font-normal text-muted">oleh {{ $l->creator?->name }}</div></td>
                            <td class="text-xs">{{ collect(['Dashboard' => $l->show_dashboard, 'Meeting room' => $l->show_availability])->filter()->keys()->join(', ') }}</td>
                            <td class="text-xs">
                                @if ($l->revoked_at)<span class="badge bg-red-50 text-red-800">Dinonaktifkan</span>
                                @elseif ($l->expires_at){{ $l->expires_at->isPast() ? 'Kedaluwarsa' : 's/d '.$l->expires_at->translatedFormat('j M Y') }}
                                @else Tanpa batas @endif
                            </td>
                            <td class="text-xs">{{ $l->access_count }}x<div class="text-muted">{{ $l->last_accessed_at?->diffForHumans() }}</div></td>
                            <td>
                                @if ($l->isValid())
                                    <div x-data="{ copied: false }" class="flex items-center gap-2">
                                        <input class="input min-h-9 w-56 text-xs" readonly value="{{ $l->url() }}" aria-label="Link {{ $l->label }}" @focus="$el.select()">
                                        <button type="button" class="btn-secondary min-h-9 text-xs" @click="navigator.clipboard.writeText('{{ $l->url() }}'); copied = true; setTimeout(() => copied = false, 1500)" x-text="copied ? 'Tersalin' : 'Salin'"></button>
                                    </div>
                                @endif
                            </td>
                            <td class="text-right">
                                @if ($l->isValid())
                                    <form method="POST" action="{{ route('share-links.revoke', $l) }}" onsubmit="return confirm('Nonaktifkan link ini? Penerima tidak bisa membukanya lagi.')">
                                        @csrf<button class="text-xs font-bold text-red-700">Nonaktifkan</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-muted">Belum ada link.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <form method="POST" action="{{ route('share-links.store') }}" class="card flex-[1_1_300px] space-y-3 p-5">
        @csrf
        <h2 class="font-extrabold">Buat link baru</h2>
        <div><label class="label" for="label">Label (untuk siapa)</label><input class="input" id="label" name="label" required maxlength="100" placeholder="contoh: GM / Owner" value="{{ old('label') }}"></div>
        <fieldset class="space-y-2 text-sm">
            <legend class="label">Halaman yang dibagikan</legend>
            <label class="flex items-center gap-2"><input type="checkbox" name="show_dashboard" value="1" class="size-4 accent-brand" checked>Dashboard forecast</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="show_availability" value="1" class="size-4 accent-brand" checked>Ketersediaan meeting room</label>
        </fieldset>
        <div><label class="label" for="expires_in_days">Berlaku (hari)</label><input class="input" type="number" min="1" max="365" id="expires_in_days" name="expires_in_days" placeholder="Kosong = tanpa batas" value="{{ old('expires_in_days') }}"></div>
        <button class="btn-primary w-full">Buat link</button>
    </form>
</div>
@endsection
