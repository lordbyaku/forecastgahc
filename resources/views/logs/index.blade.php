@extends('layouts.app', ['title' => 'Riwayat Perubahan'])

@section('content')
<header class="mb-5 flex flex-wrap items-end justify-between gap-4">
    <h1 class="text-2xl font-extrabold">Riwayat Perubahan Data</h1>
</header>
<form method="GET" class="card mb-4 flex flex-wrap items-end gap-3 p-4">
    <x-date-range :period="$period" />
    <div><label class="label text-xs" for="type">Jenis data</label>
        <select class="input" id="type" name="type">
            <option value="">Semua</option>
            @foreach ($types as $t)<option value="{{ $t }}" @selected(request('type') === $t)>{{ $t }}</option>@endforeach
        </select></div>
    <button class="btn-primary">Tampilkan</button>
</form>
<div class="card overflow-x-auto">
    <table class="table-base min-w-[800px]">
        <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Data</th><th>Perubahan</th></tr></thead>
        <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="whitespace-nowrap text-xs">{{ $log->created_at->translatedFormat('j M Y H:i') }}</td>
                    <td>{{ $log->user?->name ?? 'Sistem' }}</td>
                    <td><span class="badge bg-slate-100 text-slate-700">{{ $log->action }}</span></td>
                    <td class="text-xs"><b>{{ $log->subject_type }}</b> {{ $log->description }}</td>
                    <td class="text-xs">
                        @if ($log->action === 'updated' && is_array($log->changes))
                            @foreach ($log->changes as $field => $c)
                                <div><span class="font-semibold">{{ $field }}</span>: {{ is_scalar($c['old'] ?? null) ? $c['old'] : json_encode($c['old'] ?? null) }} → {{ is_scalar($c['new'] ?? null) ? $c['new'] : json_encode($c['new'] ?? null) }}</div>
                            @endforeach
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-muted">Belum ada riwayat.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
