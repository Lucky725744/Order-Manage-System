<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    /** Reserve available units when an order is confirmed. Call inside the order transaction. */
    public function reserveForOrder(Order $order): void
    {
        foreach ($order->items as $item) {
            $product = Product::query()->whereKey($item->product_id)->lockForUpdate()->firstOrFail();
            $stockMilli = (int) round((float) $product->stock_quantity * 1000);
            $quantityMilli = (int) round((float) $item->quantity * 1000);

            if ($stockMilli < $quantityMilli) {
                throw ValidationException::withMessages(['stock' => "Insufficient stock for {$product->sku}."]);
            }

            $product->stock_quantity = number_format(($stockMilli - $quantityMilli) / 1000, 3, '.', '');
            $product->updated_by = auth()->id();
            $product->save();

            InventoryMovement::create([
                'product_id' => $product->id,
                'order_id' => $order->id,
                'movement_type' => 'reservation',
                'quantity_delta' => number_format(0 - $quantityMilli / 1000, 3, '.', ''),
                'quantity_after' => $product->stock_quantity,
                'reason' => 'Order confirmed',
                'created_by' => auth()->id(),
            ]);
        }
    }

    /** Release reserved units when a confirmed order is cancelled. Call inside the order transaction. */
    public function releaseForOrder(Order $order): void
    {
        foreach ($order->items as $item) {
            $product = Product::withTrashed()->whereKey($item->product_id)->lockForUpdate()->firstOrFail();
            $stockMilli = (int) round((float) $product->stock_quantity * 1000);
            $quantityMilli = (int) round((float) $item->quantity * 1000);
            $product->stock_quantity = number_format(($stockMilli + $quantityMilli) / 1000, 3, '.', '');
            $product->updated_by = auth()->id();
            $product->save();

            InventoryMovement::create([
                'product_id' => $product->id,
                'order_id' => $order->id,
                'movement_type' => 'release',
                'quantity_delta' => number_format($quantityMilli / 1000, 3, '.', ''),
                'quantity_after' => $product->stock_quantity,
                'reason' => 'Order cancelled',
                'created_by' => auth()->id(),
            ]);
        }
    }

    public function recordInitialStock(Product $product, int $quantityMilli): ?InventoryMovement
    {
        if ($quantityMilli <= 0) {
            return null;
        }

        return InventoryMovement::create([
            'product_id' => $product->id,
            'movement_type' => 'adjustment',
            'quantity_delta' => number_format($quantityMilli / 1000, 3, '.', ''),
            'quantity_after' => number_format($quantityMilli / 1000, 3, '.', ''),
            'reason' => 'Initial stock',
            'created_by' => auth()->id(),
        ]);
    }

    public function adjust(Product $product, string $quantityDelta, string $reason): InventoryMovement
    {
        return DB::transaction(function () use ($product, $quantityDelta, $reason) {
            $product = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $currentMilli = (int) round((float) $product->stock_quantity * 1000);
            $deltaMilli = (int) round((float) $quantityDelta * 1000);
            $newStockMilli = $currentMilli + $deltaMilli;

            if ($deltaMilli === 0) {
                throw ValidationException::withMessages(['quantity_delta' => 'Adjustment must change stock.']);
            }
            if ($newStockMilli < 0) {
                throw ValidationException::withMessages(['quantity_delta' => 'Stock cannot be reduced below zero.']);
            }

            $newStock = number_format($newStockMilli / 1000, 3, '.', '');
            $quantityDelta = number_format($deltaMilli / 1000, 3, '.', '');
            $product->stock_quantity = $newStock;
            $product->updated_by = auth()->id();
            $product->save();

            $movement = InventoryMovement::create([
                'product_id' => $product->id,
                'movement_type' => 'adjustment',
                'quantity_delta' => $quantityDelta,
                'quantity_after' => $newStock,
                'reason' => $reason,
                'created_by' => auth()->id(),
            ]);

            $this->auditLogService->record($movement, 'inventory.adjusted', null, [
                'product_id' => $movement->product_id,
                'quantity_delta' => $movement->quantity_delta,
                'quantity_after' => $movement->quantity_after,
                'reason' => $movement->reason,
            ]);

            return $movement;
        });
    }
}
