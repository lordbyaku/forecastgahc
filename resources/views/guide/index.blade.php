@extends('layouts.app', ['title' => 'Panduan Pengguna'])

@section('content')
<div class="text-[13px] font-semibold text-muted">Bantuan</div>
<h1 class="mt-1 mb-5 text-2xl font-extrabold">Panduan Pengguna</h1>

<div class="flex flex-wrap items-start gap-5">
    <nav class="card flex-[1_1_220px] p-4 xl:sticky xl:top-6 xl:max-w-64" aria-label="Daftar isi panduan">
        <div class="mb-2 text-xs font-bold uppercase tracking-wide text-muted">Daftar isi</div>
        <ol class="space-y-1 text-[13px]">
            @foreach ($sections as $s)
                <li><a href="#{{ $s['id'] }}" class="block rounded-lg px-2 py-1 font-semibold hover:bg-brand-soft hover:text-brand-dark">{{ $s['title'] }}</a></li>
            @endforeach
        </ol>
        <button type="button" class="btn-primary mt-4 w-full text-[13px]" @click="$dispatch('trisna-open')">Tanya Trisna</button>
    </nav>

    <article class="card guide-content min-w-0 flex-[3_1_560px] p-6 sm:p-8">
        {!! $html !!}
    </article>
</div>
@endsection
