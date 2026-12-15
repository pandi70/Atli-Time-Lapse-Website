<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;

/**
 * Writes field-level old/new values to audit_logs on create, update and delete (SRS §8.2).
 * Models can list noisy columns in $auditExclude.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn ($model) => AuditLog::record('created', $model, [], $model->auditValues($model->getAttributes())));

        static::updated(function ($model) {
            $changes = $model->auditValues($model->getChanges());
            if ($changes === []) {
                return;
            }
            $old = array_intersect_key($model->getOriginal(), $changes);
            AuditLog::record('updated', $model, $model->auditValues($old), $changes);
        });

        static::deleted(fn ($model) => AuditLog::record('deleted', $model, $model->auditValues($model->getAttributes()), []));
    }

    protected function auditValues(array $values): array
    {
        $exclude = array_merge(['updated_at', 'created_at', 'lock_version'], $this->auditExclude ?? []);

        return array_map(
            fn ($value) => $value instanceof \DateTimeInterface ? $value->format(DATE_ATOM) : $value,
            array_diff_key($values, array_flip($exclude)),
        );
    }
}
