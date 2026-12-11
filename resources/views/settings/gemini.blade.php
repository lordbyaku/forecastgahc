@extends('layouts.app', ['title' => 'AI Tanya Trisna'])

@section('content')
<div class="text-[13px] font-semibold text-muted">Pengaturan · Khusus Admin</div>
<h1 class="mt-1 mb-4 text-2xl font-extrabold">Master Data</h1>
@include('master.tabs', ['current' => 'ai-trisna'])

<div class="flex flex-wrap items-start gap-5">
    <section class="card min-w-0 flex-[1_1_420px] max-w-xl p-6">
        <h2 class="font-extrabold">Kunci API Gemini</h2>
        <p class="mt-1 text-sm text-muted">Dipakai Tanya Trisna untuk menjawab dengan AI. Tanpa kunci, Trisna tetap menjawab dari panduan.</p>

        <div class="mt-4 rounded-xl bg-brand-soft px-4 py-3 text-sm">
            @if ($source === 'database')
                <div class="font-bold">Aktif · kunci dari aplikasi</div>
                <div class="mt-0.5 font-mono">{{ $masked }}</div>
            @elseif ($source === 'env')
                <div class="font-bold">Aktif · kunci dari file .env server</div>
                <div class="mt-0.5 font-mono">{{ $masked }}</div>
                <div class="mt-1 text-xs text-muted">Kunci yang Anda simpan di sini akan dipakai menggantikan kunci .env.</div>
            @else
                <div class="font-bold">Belum aktif</div>
                <div class="mt-0.5 text-xs text-muted">Trisna menjawab dari panduan saja.</div>
            @endif
        </div>

        <form method="POST" action="{{ route('settings.gemini.update') }}" class="mt-5 space-y-4">
            @csrf @method('PUT')
            <div>
                <label class="label" for="api_key">{{ $source ? 'Ganti kunci API' : 'Kunci API' }}</label>
                <input class="input font-mono" id="api_key" name="api_key" type="password" autocomplete="off" spellcheck="false"
                       placeholder="{{ $source ? 'Kosongkan bila tidak diganti' : 'Tempel kunci dari Google AI Studio' }}">
                <p class="mt-1 text-xs text-muted">Kunci gratis dari <a class="font-semibold underline" href="https://aistudio.google.com/apikey" target="_blank" rel="noopener noreferrer">aistudio.google.com/apikey</a>. Disimpan terenkripsi dan tidak pernah ditampilkan utuh.</p>
            </div>
            <div>
                <label class="label" for="model">Model</label>
                <select class="input" id="model" name="model">
                    @foreach ($models + [$model => $model] as $value => $label)
                        <option value="{{ $value }}" @selected($value === $model)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn-primary">Simpan</button>
        </form>

        @if ($source)
            <div class="mt-5 flex flex-wrap gap-2 border-t border-line pt-4">
                <form method="POST" action="{{ route('settings.gemini.test') }}">
                    @csrf
                    <button class="btn-secondary">Tes kunci</button>
                </form>
                @if ($source === 'database')
                    <form method="POST" action="{{ route('settings.gemini.destroy') }}" onsubmit="return confirm('Hapus kunci API Gemini dari aplikasi?')">
                        @csrf @method('DELETE')
                        <button class="btn-danger">Hapus kunci</button>
                    </form>
                @endif
            </div>
        @endif
    </section>

    <section class="card min-w-0 flex-[1_1_300px] max-w-md p-6 text-sm">
        <h2 class="font-extrabold">Catatan</h2>
        <ul class="mt-2 list-disc space-y-1.5 pl-5 text-muted">
            <li>Di paket gratis, Google dapat memakai isi percakapan untuk meningkatkan produknya. Yang dikirim hanya panduan dan pertanyaan pengguna.</li>
            <li>Bila kuota gratis habis atau Gemini gangguan, Trisna otomatis menjawab dari panduan.</li>
            <li>Setiap perubahan tercatat di <b>Riwayat Perubahan</b> tanpa isi kunci.</li>
        </ul>
    </section>
</div>
@endsection
