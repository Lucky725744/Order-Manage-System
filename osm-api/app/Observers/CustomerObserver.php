<?php

namespace App\Observers;

use App\Models\Customer;
use App\Services\AuditLogService;

class CustomerObserver
{
    private const AUDITED_ATTRIBUTES = [
        'customer_number',
        'name',
        'email',
        'mobile',
        'company_name',
        'is_active',
    ];

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Handle the Customer "created" event.
     */
    public function created(Customer $customer): void
    {
        $after = $customer->only([
            'customer_number',
            'name',
            'email',
            'mobile',
            'company_name',
        ]);

        $this->auditLogService->record($customer, 'customer.created', null, $after);
    }

    /**
     * Handle the Customer "updated" event.
     */
    public function updated(Customer $customer): void
    {
        if ($customer->isDeleting ?? false) {
            return;
        }

        $changedKeys = array_intersect(array_keys($customer->getChanges()), self::AUDITED_ATTRIBUTES);

        if ($changedKeys === []) {
            return;
        }

        $before = [];
        $after = [];

        foreach ($changedKeys as $key) {
            $before[$key] = $customer->getOriginal($key);
            $after[$key] = $customer->getAttribute($key);
        }

        $this->auditLogService->record($customer, 'customer.updated', $before, $after);
    }

    /**
     * Handle the Customer "deleted" event.
     */
    public function deleted(Customer $customer): void
    {
        if ($customer->isForceDeleting()) {
            $this->auditLogService->record(
                $customer,
                'customer.force_deleted',
                $customer->only(self::AUDITED_ATTRIBUTES),
                null,
            );

            return;
        }

        $this->auditLogService->record(
            $customer,
            'customer.deleted',
            ['is_active' => $customer->getOriginal('is_active', true)],
            ['is_active' => false],
        );
    }

    /**
     * Handle the Customer "restored" event.
     */
    public function restored(Customer $customer): void
    {
        //
    }

    /**
     * Handle the Customer "force deleted" event.
     */
    public function forceDeleted(Customer $customer): void
    {
        //
    }
}