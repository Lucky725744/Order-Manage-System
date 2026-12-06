<?php

namespace App\Observers;

use App\Models\Order;
use App\Services\AuditLogService;

class OrderObserver
{
    private const AUDITED_ATTRIBUTES = [
        'customer_id',
        'assigned_to',
        'order_date',
        'status',
        'priority',
        'currency',
        'subtotal',
        'discount_amount',
        'tax_rate',
        'tax_amount',
        'total_amount',
    ];

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Handle the Order "created" event.
     */
    public function created(Order $order): void
    {
        $this->auditLogService->record($order, 'order.created', null, [
            'order_number' => $order->order_number,
            'customer_id' => $order->customer_id,
            'status' => $order->status,
            'total_amount' => $order->total_amount,
        ]);
    }

    public function saving(Order $order): void
    {
        if ($order->itemsUpdated && ! $order->isDirty()) {
            $this->auditLogService->record(
                $order,
                'order.items_updated',
                ['items' => $order->previousItems],
                ['items' => $order->items()->get(['product_id', 'product_name', 'sku', 'quantity', 'unit_price', 'line_total'])->toArray()],
            );
        }
    }

    /**
     * Handle the Order "updated" event.
     */
    public function updated(Order $order): void
    {
        if ($order->skipAudit ?? false) {
            return;
        }

        $changedKeys = array_values(array_intersect(
            array_keys($order->getChanges()),
            self::AUDITED_ATTRIBUTES,
        ));
        $itemsUpdated = $order->itemsUpdated ?? false;

        if ($changedKeys === [] && ! $itemsUpdated) {
            return;
        }

        $before = [];
        $after = [];

        foreach ($changedKeys as $key) {
            $before[$key] = $order->getOriginal($key);
            $after[$key] = $order->getAttribute($key);
        }

        if ($itemsUpdated) {
            $before['items'] = $order->previousItems ?? [];
            $after['items'] = $order->items()
                ->get(['product_id', 'product_name', 'sku', 'quantity', 'unit_price', 'line_total'])
                ->toArray();
        }

        $action = $itemsUpdated
            ? 'order.items_updated'
            : (in_array('assigned_to', $changedKeys, true) && count($changedKeys) === 1
                ? 'order.assigned'
                : (in_array('status', $changedKeys, true) && count($changedKeys) === 1 ? 'order.status_changed' : 'order.updated'));

        $this->auditLogService->record($order, $action, $before, $after);
    }

    /**
     * Handle the Order "deleted" event.
     */
    public function deleted(Order $order): void
    {
        $this->auditLogService->record(
            $order,
            'order.deleted',
            $order->only(['status', 'total_amount']),
            null,
        );
    }

    /**
     * Handle the Order "restored" event.
     */
    public function restored(Order $order): void
    {
        //
    }

    /**
     * Handle the Order "force deleted" event.
     */
    public function forceDeleted(Order $order): void
    {
        //
    }
}
