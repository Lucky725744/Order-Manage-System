<?php

namespace App\Support;

use App\Models\User;

final class OrderStatusHelper
{
    public const ORDER_STATUSES = [
        ['value' => 'draft', 'label' => 'Draft', 'severity' => 'secondary', 'icon' => 'pi pi-file'],
        ['value' => 'pending', 'label' => 'Pending', 'severity' => 'warn', 'icon' => 'pi pi-clock'],
        ['value' => 'confirmed', 'label' => 'Confirmed', 'severity' => 'info', 'icon' => 'pi pi-check-circle'],
        ['value' => 'processing', 'label' => 'Processing', 'severity' => 'info', 'icon' => 'pi pi-sync'],
        ['value' => 'ready', 'label' => 'Ready', 'severity' => 'success', 'icon' => 'pi pi-box'],
        ['value' => 'completed', 'label' => 'Completed', 'severity' => 'success', 'icon' => 'pi pi-check'],
        ['value' => 'returned', 'label' => 'Returned', 'severity' => 'secondary', 'icon' => 'pi pi-replay'],
        ['value' => 'cancelled', 'label' => 'Cancelled', 'severity' => 'danger', 'icon' => 'pi pi-times-circle'],
    ];

    public const ENTITY_STATUSES = [
        ['value' => true, 'label' => 'Active', 'severity' => 'success', 'icon' => 'pi pi-check-circle'],
        ['value' => false, 'label' => 'Inactive', 'severity' => 'secondary', 'icon' => 'pi pi-ban'],
    ];

    public const PRIORITIES = [
        ['value' => 'low', 'label' => 'Low', 'severity' => 'secondary', 'icon' => 'pi pi-angle-down'],
        ['value' => 'normal', 'label' => 'Normal', 'severity' => 'info', 'icon' => 'pi pi-minus'],
        ['value' => 'high', 'label' => 'High', 'severity' => 'warn', 'icon' => 'pi pi-angle-up'],
        ['value' => 'urgent', 'label' => 'Urgent', 'severity' => 'danger', 'icon' => 'pi pi-bolt'],
    ];

    public const ORDER_TRANSITIONS = [
        'draft' => ['pending', 'cancelled'],
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['processing', 'cancelled'],
        'processing' => ['ready', 'cancelled'],
        'ready' => ['completed', 'cancelled'],
        'completed' => [],
        'returned' => [],
        'cancelled' => [],
    ];

    private const STAFF_TRANSITIONS = [
        'confirmed' => ['processing'],
        'processing' => ['ready'],
    ];

    public static function orderStatuses(): array
    {
        return self::ORDER_STATUSES;
    }

    public static function entityStatuses(): array
    {
        return self::ENTITY_STATUSES;
    }

    public static function priorities(): array
    {
        return self::PRIORITIES;
    }

    public static function transitions(?User $user = null): array
    {
        if (! self::isStaffOnly($user)) {
            return self::ORDER_TRANSITIONS;
        }

        $scoped = [];
        foreach (self::ORDER_TRANSITIONS as $status => $nextStatuses) {
            $scoped[$status] = array_values(array_intersect($nextStatuses, self::STAFF_TRANSITIONS[$status] ?? []));
        }

        return $scoped;
    }

    public static function orderStatusValues(): array
    {
        return array_column(self::ORDER_STATUSES, 'value');
    }

    public static function priorityValues(): array
    {
        return array_column(self::PRIORITIES, 'value');
    }

    public static function allowedNextStatuses(string $status, ?User $user = null): array
    {
        $allowed = self::ORDER_TRANSITIONS[$status] ?? [];
        /* Allowing only staff to transition from confirmed to processing and processing to ready */
        /*
        if (self::isStaffOnly($user)) {
            return array_values(array_intersect($allowed, self::STAFF_TRANSITIONS[$status] ?? []));
        }

        */

        return $allowed;
    }

    public static function canTransition(string $fromStatus, string $toStatus): bool
    {
        return in_array($toStatus, self::ORDER_TRANSITIONS[$fromStatus] ?? [], true);
    }

    public static function isStaffAllowedTransition(string $fromStatus, string $toStatus): bool
    {
        return in_array($toStatus, self::STAFF_TRANSITIONS[$fromStatus] ?? [], true);
    }

    public static function isStaffOnly(?User $user): bool
    {
        return $user !== null && $user->hasRole('staff') && ! $user->hasRole('admin');
    }
}
