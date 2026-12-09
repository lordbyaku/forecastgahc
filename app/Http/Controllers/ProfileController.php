<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('profile.pin');
    }

    public function updatePin(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_pin' => ['required', 'digits:5'],
            'pin' => ['required', 'digits:5', 'confirmed', 'different:current_pin'],
        ], [
            'pin.confirmed' => 'Konfirmasi PIN tidak sama.',
            'pin.different' => 'PIN baru harus berbeda dari PIN lama.',
        ]);

        $user = $request->user();
        if (! Hash::check($data['current_pin'], $user->password)) {
            throw ValidationException::withMessages(['current_pin' => 'PIN lama salah.']);
        }

        $user->update(['password' => $data['pin']]);

        return back()->with('status', 'PIN berhasil diganti.');
    }
}
