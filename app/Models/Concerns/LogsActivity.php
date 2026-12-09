<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Mencatat setiap create/update/delete model ke tabel activity_logs.
 */
trait LogsActivity
{
    /** Kolom yang tidak perlu dicatat. */
    protected static array $activityIgnored = ['updated_at', 'created_at', 'password', 'remember_token', 'token', 'token_hash'];

    public static function bootLogsActivity(): void
    {
        static::created(fn (Model $model) => static::writeActivity($model, 'created', $model->getAttributes()));

        static::updated(function (Model $model) {
            $changes = [];
            foreach ($model->getChanges() as $key => $value) {
                if (in_array($key, static::$activityIgnored, true)) {
                    continue;
                }
                $changes[$key] = ['old' => $model->getOriginal($key), 'new' => $value];
            }
            if ($changes) {
                static::writeActivity($model, 'updated', $changes);
            }
        });

        static::deleted(fn (Model $model) => static::writeActivity($model, 'deleted', null));
    }

    protected static function writeActivity(Model $model, string $action, ?array $changes): void
    {
        if (is_array($changes)) {
            $changes = array_diff_key($changes, array_flip(static::$activityIgnored));
        }

        ActivityLog::record($action, $model, $changes);
    }

    /** Teks singkat untuk ditampilkan di log. */
    public function activityLabel(): string
    {
        return (string) ($this->name ?? $this->company_name ?? $this->label ?? ('#'.$this->getKey()));
    }
}
