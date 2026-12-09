@extends('layouts.app', ['title' => 'Ganti PIN'])

@section('content')
<h1 class="text-2xl font-extrabold">Ganti PIN</h1>
<form method="POST" action="{{ route('profile.pin.update') }}" class="card mt-6 max-w-md space-y-4 p-6">
    @csrf @method('PUT')
    <div>
        <label class="label" for="current_pin">PIN lama</label>
        <input class="input" id="current_pin" name="current_pin" type="password" inputmode="numeric" maxlength="5" required>
    </div>
    <div>
        <label class="label" for="pin">PIN baru (5 digit)</label>
        <input class="input" id="pin" name="pin" type="password" inputmode="numeric" maxlength="5" required>
    </div>
    <div>
        <label class="label" for="pin_confirmation">Ulangi PIN baru</label>
        <input class="input" id="pin_confirmation" name="pin_confirmation" type="password" inputmode="numeric" maxlength="5" required>
    </div>
    <button class="btn-primary">Simpan PIN</button>
</form>
@endsection
