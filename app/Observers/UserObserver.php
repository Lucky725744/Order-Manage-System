<?php

namespace App\Observers;

use App\Models\User;
use App\Services\AuditLogService;

class UserObserver
{
    private const AUDITED_ATTRIBUTES = [
        'name',
        'email',
        'is_active',
    ];

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Handle the User "created" event.
     */
    public function created(User $user): void
    {
        $this->auditLogService->record($user, 'user.created', null, [
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => $user->is_active,
        ]);
    }

    /**
     * Handle the User "updated" event.
     */
    public function updated(User $user): void
    {
        if ($user->isDeleting ?? false) {
            return;
        }

        $changedKeys = array_intersect(array_keys($user->getChanges()), self::AUDITED_ATTRIBUTES);
        $rolesSynced = $user->rolesSynced ?? false;

        if ($changedKeys === [] && ! $rolesSynced) {
            return;
        }

        $before = [];
        $after = [];

        foreach ($changedKeys as $key) {
            $before[$key] = $user->getOriginal($key);
            $after[$key] = $user->getAttribute($key);
        }

        if ($rolesSynced) {
            $before['role_ids'] = $user->previousRoleIds ?? [];
            $after['role_ids'] = $user->roles()->pluck('roles.id')->all();
        }

        $this->auditLogService->record($user, 'user.updated', $before, $after);
    }

    /**
     * Handle the User "deleted" event.
     */
    public function deleted(User $user): void
    {
        $this->auditLogService->record(
            $user,
            'user.deleted',
            ['is_active' => $user->getOriginal('is_active', true)],
            ['is_active' => false],
        );
    }

    /**
     * Handle the User "restored" event.
     */
    public function restored(User $user): void
    {
        //
    }

    /**
     * Handle the User "force deleted" event.
     */
    public function forceDeleted(User $user): void
    {
        //
    }
}