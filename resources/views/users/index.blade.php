@extends('layouts.app', ['title' => 'Pengguna'])

@section('content')
<h1 class="mb-5 text-2xl font-extrabold">Pengguna &amp; PIN</h1>

<div class="flex flex-wrap items-start gap-5">
    <section class="card min-w-0 flex-[999_1_640px] p-5">
        <div class="overflow-x-auto">
            <table class="table-base min-w-[640px]">
                <thead><tr><th>Nama</th><th>Role</th><th>Aktif</th><th>Reset PIN</th><th>Login terakhir</th><th></th></tr></thead>
                <tbody>
                    @foreach ($users as $u)
                        <tr>
                            <td colspan="6" class="p-0">
                                <form method="POST" action="{{ route('users.update', $u) }}" class="grid grid-cols-[1.3fr_1.3fr_.6fr_1fr_1.2fr_auto] items-center gap-3 px-3 py-2">
                                    @csrf @method('PUT')
                                    <label class="sr-only" for="n{{ $u->id }}">Nama</label>
                                    <input class="input" id="n{{ $u->id }}" name="name" value="{{ $u->name }}" required>
                                    <label class="sr-only" for="r{{ $u->id }}">Role</label>
                                    <select class="input" id="r{{ $u->id }}" name="role" @disabled($u->is(auth()->user()))>
                                        @foreach ($roles as $value => $label)<option value="{{ $value }}" @selected($u->role->value === $value)>{{ $label }}</option>@endforeach
                                    </select>
                                    @if ($u->is(auth()->user()))<input type="hidden" name="role" value="{{ $u->role->value }}">@endif
                                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="size-4 accent-brand" @checked($u->is_active) @disabled($u->is(auth()->user()))><span class="sr-only">Aktif</span></label>
                                    <label class="sr-only" for="p{{ $u->id }}">PIN baru</label>
                                    <input class="input" id="p{{ $u->id }}" name="pin" inputmode="numeric" maxlength="5" placeholder="PIN baru">
                                    <span class="text-xs text-muted">{{ $u->last_login_at?->translatedFormat('j M Y H:i') ?? '-' }}</span>
                                    <button class="btn-secondary text-[13px]">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-xs text-muted">Kosongkan kolom PIN baru jika tidak ingin mereset. Role <b>Viewer</b> hanya bisa melihat (read only).</p>
    </section>

    <form method="POST" action="{{ route('users.store') }}" class="card flex-[1_1_300px] space-y-3 p-5">
        @csrf
        <h2 class="font-extrabold">Tambah pengguna</h2>
        <div><label class="label" for="name">Nama (dipakai saat login)</label><input class="input" id="name" name="name" required maxlength="60" value="{{ old('name') }}"></div>
        <div><label class="label" for="role">Role</label>
            <select class="input" id="role" name="role">@foreach ($roles as $value => $label)<option value="{{ $value }}" @selected(old('role', 'sales') === $value)>{{ $label }}</option>@endforeach</select></div>
        <div><label class="label" for="pin">PIN (5 digit)</label><input class="input" id="pin" name="pin" inputmode="numeric" maxlength="5" required></div>
        <button class="btn-primary w-full">Tambah</button>
        <div class="rounded-lg bg-ground p-3 text-xs leading-relaxed text-muted">
            <b class="text-ink">Hak akses</b><br>
            Admin: semua menu.<br>
            Manager: semua booking, forecast revenue room, share link, riwayat.<br>
            Sales: input &amp; ubah booking miliknya.<br>
            Viewer: hanya melihat.
        </div>
    </form>
</div>
@endsection
