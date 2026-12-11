<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/** Pengaturan aplikasi (key-value), dibaca dari cache. */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    public const THEMES = [
        'glass' => 'Glass Gradasi',
        'glass-solid' => 'Glass Solid',
        'glass-navy' => 'Glass Navy Gold',
        'classic' => 'Klasik',
    ];

    public const DEFAULT_THEME = 'glass';

    public static function get(string $key, ?string $default = null): ?string
    {
        try {
            $all = Cache::rememberForever('app-settings', fn () => Schema::hasTable('settings')
                ? static::query()->pluck('value', 'key')->all()
                : []);
        } catch (\Throwable) {
            return $default; // database belum siap (mis. saat deploy pertama)
        }

        return $all[$key] ?? $default;
    }

    public static function put(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('app-settings');
    }

    /** Tema tampilan untuk SEMUA pengguna, dipilih Admin/Manager. */
    public static function theme(): string
    {
        $theme = static::get('theme', self::DEFAULT_THEME);

        return array_key_exists($theme, self::THEMES) ? $theme : self::DEFAULT_THEME;
    }
}
