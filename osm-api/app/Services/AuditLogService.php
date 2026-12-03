<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditLogService
{
    public function record(Model $subject, string $action, ?array $oldValues = null, ?array $newValues = null): AuditLog
    {
        $actorId = auth()->id();

        return AuditLog::create([
            'actor_id' => $actorId,
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_by' => $actorId,
        ]);
    }
}
