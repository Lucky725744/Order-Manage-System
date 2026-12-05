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

    public function reserveForOrder(Order $order): void
    {
        $items = $order->items()->get(['product_id', 'quantity'])->toArray();
        $this->reconcileOrderReservation($order, $this->reservedQuantities($order), $items, 'Order created');
    }

    public function replaceOrderReservation(Order $order, array $nextItems): void
    {
        $this->reconcileOrderReservation($order, $this->reservedQuantities($order), $nextItems, 'Order updated');
    }

    public function releaseForOrder(Order $order): void
    {
        $this->reconcileOrderReservation($order, $this->reservedQuantities($order), [], 'Order cancelled');
    }

    private function reservedQuantities(Order $order): array
    {
        $reserved = [];
        $movements = InventoryMovement::query()
            ->where('order_id', $order->id)
            ->whereIn('movement_type', ['reservation', 'release'])
            ->get(['product_id', 'quantity_delta']);

        foreach ($movements as $movement) {
            $productId = (int) $movement->product_id;
            $reserved[$productId] = ($reserved[$productId] ?? 0) - $this->quantityMilli($movement->quantity_delta);
        }

        return array_filter($reserved, fn (int $quantity) => $quantity !== 0);
    }

    private function reconcileOrderReservation(Order $order, array $previous, array $nextItems, string $reason): void
    {
        if (! DB::transactionLevel()) {
            throw new \LogicException('Order stock changes must run inside the order transaction.');
        }

        $next = $this->quantitiesByProduct($nextItems);
        ksort($previous);
        $productIds = collect(array_keys($previous + $next))->map(fn ($id) => (int) $id)->sort()->values();
        if ($productIds->isEmpty()) {
            return;
        }

        $products = Product::withTrashed()->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        foreach ($productIds as $productId) {
            $product = $products->get($productId);
            if (! $product) {
                throw ValidationException::withMessages(['items' => 'A product in this order is no longer available.']);
            }

            $oldQuantity = max($previous[$productId] ?? 0, 0);
            $newQuantity = $next[$productId] ?? 0;
            $delta = $newQuantity - $oldQuantity;
            if ($delta === 0) {
                continue;
            }

            if ($delta > 0 && (! $product->is_active || $product->trashed())) {
                throw ValidationException::withMessages(['items' => "{$product->sku} is inactive and cannot be ordered."]);
            }

            $stock = $this->quantityMilli($product->stock_quantity);
            if ($delta > $stock) {
                throw ValidationException::withMessages(['stock' => "Insufficient stock for {$product->sku}. Available: ".number_format($stock / 1000, 3, '.', '').'.']);
            }

            $updatedStock = $stock - $delta;
            $product->stock_quantity = number_format($updatedStock / 1000, 3, '.', '');
            $product->updated_by = auth()->id();
            $product->save();

            $movement = InventoryMovement::create([
                'product_id' => $product->id,
                'order_id' => $order->id,
                'movement_type' => $delta > 0 ? 'reservation' : 'release',
                'quantity_delta' => number_format(-$delta / 1000, 3, '.', ''),
                'quantity_after' => $product->stock_quantity,
                'reason' => $reason,
                'created_by' => auth()->id(),
            ]);

            $this->auditLogService->record($movement, $delta > 0 ? 'inventory.reserved' : 'inventory.released', null, [
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity_delta' => $movement->quantity_delta,
                'quantity_after' => $movement->quantity_after,
                'reason' => $reason,
            ]);
        }
    }

    private function quantitiesByProduct(array $items): array
    {
        $quantities = [];
        foreach ($items as $item) {
            $productId = (int) (is_array($item) ? $item['product_id'] : $item->product_id);
            $quantity = is_array($item) ? $item['quantity'] : $item->quantity;
            $quantities[$productId] = ($quantities[$productId] ?? 0) + $this->quantityMilli($quantity);
        }

        ksort($quantities);
        return $quantities;
    }

    private function quantityMilli(string|int|float $quantity): int
    {
        return (int) round((float) $quantity * 1000);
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
