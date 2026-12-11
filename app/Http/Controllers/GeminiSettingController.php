<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Support\GeminiConfig;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Kunci API Gemini untuk Tanya Trisna, khusus Admin. Kunci disimpan terenkripsi dan tidak pernah ditampilkan utuh. */
class GeminiSettingController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('manage-users');

        return view('settings.gemini', [
            'source' => GeminiConfig::source(),
            'masked' => GeminiConfig::masked(),
            'model' => GeminiConfig::model(),
            'models' => GeminiConfig::MODELS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('manage-users');
        $data = $request->validate([
            'api_key' => ['nullable', 'string', 'min:20', 'max:200', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'model' => ['required', Rule::in([...array_keys(GeminiConfig::MODELS), GeminiConfig::model()])],
        ], [
            'api_key.regex' => 'Kunci API hanya berisi huruf, angka, "-" dan "_". Periksa kembali hasil salin.',
            'api_key.min' => 'Kunci API terlalu pendek. Salin utuh dari Google AI Studio.',
        ]);

        $changes = [];
        if (filled($data['api_key'] ?? null)) {
            Setting::put('gemini_api_key', Crypt::encryptString(trim($data['api_key'])));
            $changes['api_key'] = ['old' => '(disembunyikan)', 'new' => '••••'.substr(trim($data['api_key']), -4)];
        }
        if ($data['model'] !== GeminiConfig::model()) {
            $changes['model'] = ['old' => GeminiConfig::model(), 'new' => $data['model']];
        }
        Setting::put('gemini_model', $data['model']);

        if ($changes) {
            ActivityLog::record('settings', null, $changes, 'Pengaturan Gemini (Tanya Trisna) diubah');
        }

        return redirect()->route('settings.gemini')->with('status', 'Pengaturan Gemini disimpan.');
    }

    public function destroy(): RedirectResponse
    {
        Gate::authorize('manage-users');
        Setting::put('gemini_api_key', null);
        ActivityLog::record('settings', null, null, 'Kunci API Gemini di aplikasi dihapus');

        $msg = (string) config('services.gemini.key') !== ''
            ? 'Kunci di aplikasi dihapus. Trisna kembali memakai kunci dari file .env.'
            : 'Kunci dihapus. Trisna menjawab dari panduan saja (tanpa AI).';

        return redirect()->route('settings.gemini')->with('status', $msg);
    }

    /** Cek kunci tanpa memakai kuota tanya-jawab (hanya membaca info model). */
    public function test(): RedirectResponse
    {
        Gate::authorize('manage-users');
        $key = GeminiConfig::key();
        if ($key === '') {
            return back()->withErrors(['api_key' => 'Belum ada kunci API yang tersimpan.']);
        }

        try {
            $response = Http::withHeaders(['x-goog-api-key' => $key])->acceptJson()->timeout(15)
                ->get('https://generativelanguage.googleapis.com/v1beta/models/'.GeminiConfig::model());
        } catch (ConnectionException) {
            return back()->withErrors(['api_key' => 'Server tidak bisa terhubung ke Google. Coba lagi nanti.']);
        }

        return match (true) {
            $response->successful() => back()->with('status', 'Kunci valid. Trisna siap menjawab dengan Gemini ('.GeminiConfig::model().').'),
            in_array($response->status(), [400, 401, 403], true) => back()->withErrors(['api_key' => 'Kunci ditolak Google (tidak valid atau sudah dicabut).']),
            $response->status() === 404 => back()->withErrors(['model' => 'Model tidak tersedia untuk kunci ini. Pilih model lain.']),
            $response->status() === 429 => back()->with('status', 'Kunci valid, tapi kuota gratis sedang habis. Coba lagi beberapa menit lagi.'),
            default => back()->withErrors(['api_key' => 'Google membalas HTTP '.$response->status().'. Coba lagi nanti.']),
        };
    }
}
