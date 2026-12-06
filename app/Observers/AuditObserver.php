<?php

namespace App\Observers;

use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class AuditObserver
{
    public function created(Model $model): void
    {
        AuditLogger::record('created', $model, [], $model->getAttributes());
    }

    public function updated(Model $model): void
    {
        $changes = Arr::except($model->getChanges(), AuditLogger::SENSITIVE_KEYS);

        if ($changes === []) {
            return;
        }

        $oldValues = Arr::only($model->getOriginal(), array_keys($changes));

        AuditLogger::record('updated', $model, $oldValues, $changes);
    }

    public function deleted(Model $model): void
    {
        AuditLogger::record('deleted', $model, $model->getOriginal(), []);
    }
}
