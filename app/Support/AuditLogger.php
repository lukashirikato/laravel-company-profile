<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

class AuditLogger
{
    public const SENSITIVE_KEYS = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'last_login_at',
        'updated_at',
    ];

    public static function record(
        string $event,
        Model $model,
        array $oldValues = [],
        array $newValues = [],
        array $metadata = []
    ): ?AuditLog {
        try {
            $user = auth('web')->user();

            if (! $user || ! $user->isAdmin()) {
                return null;
            }

            $oldValues = self::clean($oldValues);
            $newValues = self::clean($newValues);

            if ($event === 'updated' && $oldValues === [] && $newValues === []) {
                return null;
            }

            return AuditLog::create([
                'user_id' => $user->id,
                'actor_name' => $user->name,
                'event' => $event,
                'auditable_type' => get_class($model),
                'auditable_id' => $model->getKey(),
                'model_label' => self::label($model),
                'old_values' => $oldValues ?: null,
                'new_values' => $newValues ?: null,
                'metadata' => $metadata ?: null,
                'url' => request()->fullUrl(),
                'ip_address' => request()->ip(),
                'user_agent' => substr((string) request()->userAgent(), 0, 500),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Audit log failed', [
                'event' => $event,
                'model' => get_class($model),
                'id' => $model->getKey(),
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public static function clean(array $values): array
    {
        $values = Arr::except($values, self::SENSITIVE_KEYS);

        foreach ($values as $key => $value) {
            if (is_array($value)) {
                $values[$key] = self::clean($value);
            } elseif (is_object($value)) {
                $values[$key] = (string) $value;
            }
        }

        return $values;
    }

    public static function label(Model $model): string
    {
        foreach (['order_code', 'name', 'title', 'code', 'email'] as $attribute) {
            if (filled($model->getAttribute($attribute))) {
                return substr((string) $model->getAttribute($attribute), 0, 150);
            }
        }

        return class_basename($model) . ' #' . ($model->getKey() ?? '-');
    }
}
