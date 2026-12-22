<?php

namespace App\Observers;

use App\Models\InventoryMovement;
use App\Services\AuditLogService;

class InventoryMovementObserver
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Handle the InventoryMovement "created" event.
     */
    public function created(InventoryMovement $inventoryMovement): void
    {
        if ($inventoryMovement->movement_type === 'adjustment') {
            if ($inventoryMovement->reason === 'Initial stock') {
                return;
            }

            $this->auditLogService->record($inventoryMovement, 'inventory.adjusted', null, [
                'product_id' => $inventoryMovement->product_id,
                'quantity_delta' => $inventoryMovement->quantity_delta,
                'quantity_after' => $inventoryMovement->quantity_after,
                'reason' => $inventoryMovement->reason,
            ]);

            return;
        }

        $action = $inventoryMovement->movement_type === 'return'
            ? 'inventory.returned'
            : (((float) $inventoryMovement->quantity_delta) < 0 ? 'inventory.reserved' : 'inventory.released');

        $this->auditLogService->record($inventoryMovement, $action, null, [
            'order_id' => $inventoryMovement->order_id,
            'product_id' => $inventoryMovement->product_id,
            'quantity_delta' => $inventoryMovement->quantity_delta,
            'quantity_after' => $inventoryMovement->quantity_after,
            'reason' => $inventoryMovement->reason,
        ]);
    }

    /**
     * Handle the InventoryMovement "updated" event.
     */
    public function updated(InventoryMovement $inventoryMovement): void
    {
        //
    }

    /**
     * Handle the InventoryMovement "deleted" event.
     */
    public function deleted(InventoryMovement $inventoryMovement): void
    {
        //
    }

    /**
     * Handle the InventoryMovement "restored" event.
     */
    public function restored(InventoryMovement $inventoryMovement): void
    {
        //
    }

    /**
     * Handle the InventoryMovement "force deleted" event.
     */
    public function forceDeleted(InventoryMovement $inventoryMovement): void
    {
        //
    }
}
