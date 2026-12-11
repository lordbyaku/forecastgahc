<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Kunci & model Gemini untuk Tanya Trisna.
 * Urutan: diisi Admin di Master Data (tersimpan terenkripsi di database) → GEMINI_API_KEY di .env.
 */
class GeminiConfig
{
    public const MODELS = [
        'gemini-2.5-flash' => 'Gemini 2.5 Flash (disarankan)',
        'gemini-2.5-flash-lite' => 'Gemini 2.5 Flash-Lite (lebih hemat kuota)',
        'gemini-2.0-flash' => 'Gemini 2.0 Flash',
    ];

    public static function key(): string
    {
        $stored = Setting::get('gemini_api_key');
        if ($stored) {
            try {
                return Crypt::decryptString($stored);
            } catch (DecryptException) {
                // APP_KEY berubah: kunci lama tidak bisa dibaca, pakai .env.
            }
        }

        return (string) config('services.gemini.key');
    }

    public static function model(): string
    {
        $model = Setting::get('gemini_model') ?: (string) config('services.gemini.model', 'gemini-2.5-flash');

        return preg_replace('/[^a-z0-9.\-]/i', '', $model) ?: 'gemini-2.5-flash';
    }

    /** "database" | "env" | null */
    public static function source(): ?string
    {
        if (Setting::get('gemini_api_key')) {
            return 'database';
        }

        return (string) config('services.gemini.key') !== '' ? 'env' : null;
    }

    /** Hanya 4 karakter terakhir yang pernah ditampilkan. */
    public static function masked(): ?string
    {
        $key = static::key();

        return $key === '' ? null : '••••••••'.substr($key, -4);
    }
}
