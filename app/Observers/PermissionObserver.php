<?php

namespace App\Observers;

use App\Models\Permission;
use App\Services\AuditLogService;

class PermissionObserver
{
    private const AUDITED_ATTRIBUTES = [
        'name',
        'slug',
        'description',
    ];

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Handle the Permission "created" event.
     */
    public function created(Permission $permission): void
    {
        $this->auditLogService->record(
            $permission,
            'permission.created',
            null,
            $permission->only(self::AUDITED_ATTRIBUTES),
        );
    }

    /**
     * Handle the Permission "updated" event.
     */
    public function updated(Permission $permission): void
    {
        $changedKeys = array_intersect(array_keys($permission->getChanges()), self::AUDITED_ATTRIBUTES);

        if ($changedKeys === []) {
            return;
        }

        $before = [];
        $after = [];

        foreach ($changedKeys as $key) {
            $before[$key] = $permission->getOriginal($key);
            $after[$key] = $permission->getAttribute($key);
        }

        $this->auditLogService->record($permission, 'permission.updated', $before, $after);
    }

    /**
     * Handle the Permission "deleted" event.
     */
    public function deleted(Permission $permission): void
    {
        $this->auditLogService->record(
            $permission,
            'permission.deleted',
            $permission->only(['name', 'slug']),
            null,
        );
    }

    /**
     * Handle the Permission "restored" event.
     */
    public function restored(Permission $permission): void
    {
        //
    }

    /**
     * Handle the Permission "force deleted" event.
     */
    public function forceDeleted(Permission $permission): void
    {
        //
    }
}