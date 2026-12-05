<?php

namespace App\Observers;

use App\Models\Product;
use App\Services\AuditLogService;

class ProductObserver
{
    private const AUDITED_ATTRIBUTES = [
        'sku',
        'name',
        'unit_price',
        'currency',
        'stock_quantity',
        'is_active',
    ];

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Handle the Product "created" event.
     */
    public function created(Product $product): void
    {
        $this->auditLogService->record(
            $product,
            'product.created',
            null,
            $product->only(self::AUDITED_ATTRIBUTES),
        );
    }

    /**
     * Handle the Product "updated" event.
     */
    public function updated(Product $product): void
    {
        if ($product->wasChanged('deleted_at') && $product->trashed()) {
            return;
        }

        $changedKeys = array_values(array_intersect(
            array_keys($product->getChanges()),
            self::AUDITED_ATTRIBUTES,
        ));

        if ($changedKeys === []) {
            return;
        }

        $before = [];
        foreach ($changedKeys as $key) {
            $before[$key] = $product->getOriginal($key);
        }

        $this->auditLogService->record(
            $product,
            'product.updated',
            $before,
            $product->only($changedKeys),
        );
    }

    /**
     * Handle the Product "deleted" event.
     */
    public function deleted(Product $product): void
    {
        $this->auditLogService->record(
            $product,
            'product.deleted',
            ['is_active' => $product->getOriginal('is_active')],
            ['is_active' => false],
        );
    }

    /**
     * Handle the Product "restored" event.
     */
    public function restored(Product $product): void
    {
        //
    }

    /**
     * Handle the Product "force deleted" event.
     */
    public function forceDeleted(Product $product): void
    {
        //
    }
}