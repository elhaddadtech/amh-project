<?php

namespace App\Observers;

use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Model;

/**
 * Observeur generique : enregistre creations, modifications et suppressions
 * dans le journal d'audit.
 */
class AuditObserver
{
    public function created(Model $model): void
    {
        AuditLogService::log(
            'created',
            $model,
            class_basename($model).' #'.$model->getKey().' cree',
        );
    }

    public function updated(Model $model): void
    {
        $changes = $model->getChanges();
        unset($changes['updated_at'], $changes['last_seen_at']);
        if ($changes === []) {
            return;
        }

        $before = [];
        foreach (array_keys($changes) as $key) {
            $before[$key] = $model->getOriginal($key);
        }

        AuditLogService::log(
            'updated',
            $model,
            class_basename($model).' #'.$model->getKey().' modifie',
            ['before' => $before, 'after' => $changes],
        );
    }

    public function deleted(Model $model): void
    {
        AuditLogService::log(
            'deleted',
            $model,
            class_basename($model).' #'.$model->getKey().' supprime',
        );
    }
}
