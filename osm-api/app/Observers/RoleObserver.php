<?php

namespace App\Observers;

use App\Models\Role;
use App\Services\AuditLogService;

class RoleObserver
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
     * Handle the Role "created" event.
     */
    public function created(Role $role): void
    {
        $this->auditLogService->record(
            $role,
            'role.created',
            null,
            $role->only(self::AUDITED_ATTRIBUTES),
        );
    }

    /**
     * Handle the Role "updated" event.
     */
    public function updated(Role $role): void
    {
        $changedKeys = array_intersect(array_keys($role->getChanges()), self::AUDITED_ATTRIBUTES);
        $permissionsSynced = $role->permissionsSynced ?? false;

        if ($changedKeys === [] && ! $permissionsSynced) {
            return;
        }

        $before = [];
        $after = [];

        foreach ($changedKeys as $key) {
            $before[$key] = $role->getOriginal($key);
            $after[$key] = $role->getAttribute($key);
        }

        if ($permissionsSynced) {
            $before['permission_ids'] = $role->previousPermissionIds ?? [];
            $after['permission_ids'] = $role->permissions()->pluck('permissions.id')->all();
        }

        $this->auditLogService->record($role, 'role.updated', $before, $after);
    }

    /**
     * Handle the Role "deleted" event.
     */
    public function deleted(Role $role): void
    {
        $this->auditLogService->record(
            $role,
            'role.deleted',
            $role->only(['name', 'slug']),
            null,
        );
    }

    /**
     * Handle the Role "restored" event.
     */
    public function restored(Role $role): void
    {
        //
    }

    /**
     * Handle the Role "force deleted" event.
     */
    public function forceDeleted(Role $role): void
    {
        //
    }
}