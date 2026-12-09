<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ShareLink extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected $hidden = ['token', 'token_hash'];

    protected function casts(): array
    {
        return [
            'token' => 'encrypted',
            'show_dashboard' => 'boolean',
            'show_availability' => 'boolean',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'last_accessed_at' => 'datetime',
        ];
    }

    /** Membuat link baru dengan token acak 40 karakter. */
    public static function generate(array $attributes): self
    {
        $token = Str::random(40);

        return static::create($attributes + [
            'token' => $token,
            'token_hash' => hash('sha256', $token),
        ]);
    }

    public static function findValid(string $token): ?self
    {
        $link = static::where('token_hash', hash('sha256', $token))->first();

        return $link && $link->isValid() ? $link : null;
    }

    public function isValid(): bool
    {
        return $this->revoked_at === null && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function url(): string
    {
        return route('share.show', $this->token);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
