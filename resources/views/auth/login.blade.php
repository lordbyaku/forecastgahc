@extends('layouts.base', ['title' => 'Masuk'])

@section('body')
<div class="flex min-h-screen flex-wrap">
    <section class="flex flex-[1_1_420px] flex-col justify-between gap-10 bg-sidebar p-10 text-white sm:p-14">
        <div class="flex items-center gap-3">
            <div class="flex size-11 items-center justify-center rounded-xl bg-brand font-extrabold">GA</div>
            <div><div class="font-bold">Forecast Sales</div><div class="text-sm text-[#a9b3bd]">Grand Artos Hotel</div></div>
        </div>
        <div>
            <h1 class="max-w-md text-3xl leading-tight font-extrabold sm:text-4xl">Forecast, booking &amp; ruang meeting dalam satu tempat.</h1>
            <p class="mt-4 max-w-md text-[15px] leading-relaxed text-[#c5cdd5]">Masuk dengan nama dan PIN 5 digit Anda. Hubungi admin jika lupa PIN.</p>
        </div>
        <div class="text-sm text-[#a9b3bd]">{{ parse_url(config('app.url'), PHP_URL_HOST) }}</div>
    </section>

    <section class="flex flex-[1_1_480px] items-center justify-center px-6 py-12">
        <form method="POST" action="{{ route('login.attempt') }}" class="card tilt-soft w-full max-w-sm space-y-5 p-8"
              x-init="window.clearTrisnaHistory?.()"
              x-data="{ pin: '', press(d) { if (this.pin.length < 5) this.pin += d }, back() { this.pin = this.pin.slice(0, -1) } }">
            @csrf
            <h2 class="text-2xl font-extrabold">Masuk</h2>

            <div>
                <label for="name" class="label">Nama</label>
                <input id="name" name="name" value="{{ old('name') }}" class="input" required autofocus autocomplete="username" maxlength="60">
                @error('name')<p class="error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="pin" class="label">PIN (5 digit)</label>
                <input id="pin" name="pin" x-model="pin" type="password" inputmode="numeric" pattern="\d{5}" maxlength="5"
                       autocomplete="current-password" required class="input text-center text-2xl font-extrabold tracking-[0.6em]"
                       @input="pin = pin.replace(/\D/g, '').slice(0, 5)">
                @error('pin')<p class="error">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-3 gap-2">
                @foreach (['1','2','3','4','5','6','7','8','9'] as $d)
                    <button type="button" class="btn-secondary text-lg" @click="press('{{ $d }}')" aria-label="Angka {{ $d }}">{{ $d }}</button>
                @endforeach
                <button type="button" class="btn-secondary text-sm" @click="back()" aria-label="Hapus digit">Hapus</button>
                <button type="button" class="btn-secondary text-lg" @click="press('0')" aria-label="Angka 0">0</button>
                <button type="button" class="btn-secondary text-sm" @click="pin = ''" aria-label="Kosongkan PIN">Ulang</button>
            </div>

            <button type="submit" class="btn-primary w-full" :disabled="pin.length !== 5">Masuk</button>
            <p class="text-xs leading-relaxed text-muted">Setelah 5 kali PIN salah, akun dikunci 15 menit.</p>
        </form>
    </section>
</div>
@endsection
