<?php

namespace App\Http\Controllers\Concerns;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * Mencatat CRUD master data ke activity_logs (nilai sebelum/sesudah).
 * Kolom sensitif tidak pernah disimpan; perubahan password hanya ditandai "(diubah)".
 */
trait LogsChanges
{
    private array $logHidden = ['password', 'remember_token', 'created_at', 'updated_at', 'deleted_at'];

    protected function logCreated(Model $model, string $label): void
    {
        ActivityLog::record('create', "Menambah {$label}", $model, [
            'after' => Arr::except($model->attributesToArray(), $this->logHidden),
        ]);
    }

    /** Panggil SETELAH save()/update(). */
    protected function logUpdated(Model $model, string $label): void
    {
        $after  = Arr::except($model->getChanges(), $this->logHidden);
        $before = Arr::only($model->getPrevious(), array_keys($after));

        if ($model->wasChanged('password')) {
            $after['password'] = '(diubah)';
        }

        if ($after === []) {
            return;
        }

        ActivityLog::record('update', "Mengubah {$label}", $model, ['before' => $before, 'after' => $after]);
    }

    /** Panggil SEBELUM delete(). */
    protected function logDeleted(Model $model, string $label): void
    {
        ActivityLog::record('delete', "Menghapus {$label}", $model, [
            'before' => Arr::except($model->attributesToArray(), $this->logHidden),
        ]);
    }
}
