<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;

/**
 * Writes a row to audit_logs whenever the model is created, changed or
 * deleted. Attributes listed in the model's $hidden (passwords, tokens) are
 * never written to the log.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            $model->writeAudit('created', [], $model->auditValues($model->getAttributes()));
        });

        static::updated(function ($model) {
            $new = $model->auditValues($model->getChanges());
            unset($new['updated_at']);

            if ($new === []) {
                return;
            }

            $old = array_intersect_key($model->auditValues($model->getOriginal()), $new);
            $model->writeAudit('updated', $old, $new);
        });

        static::deleted(function ($model) {
            $model->writeAudit('deleted', $model->auditValues($model->getAttributes()), []);
        });
    }

    protected function auditValues(array $values): array
    {
        return array_diff_key($values, array_flip([...$this->getHidden(), 'password', 'remember_token']));
    }

    protected function writeAudit(string $event, array $old, array $new): void
    {
        AuditLog::create([
            'user_id' => auth()->id(),
            'campus_id' => $this->getAttribute('campus_id') ?? auth()->user()?->campus_id,
            'event' => $event,
            'auditable_type' => static::class,
            'auditable_id' => $this->getKey(),
            'old_values' => $old === [] ? null : $old,
            'new_values' => $new === [] ? null : $new,
            'ip_address' => request()->ip(),
        ]);
    }
}
