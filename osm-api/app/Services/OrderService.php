<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\InventoryMovement;
use App\Services\AuditLogService;
use App\Events\OrderActivityOccurred;
use App\Support\OrderStatusHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public static function statuses(): array
    {
        return OrderStatusHelper::orderStatusValues();
    }

    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly SystemOptionsService $systemOptionsService,
        private readonly OrderNumberService $orderNumbers,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function create(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $products = Product::query()
                ->whereIn('id', collect($data['items'])->pluck('product_id'))
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($data['items'])) {
                throw ValidationException::withMessages(['items' => 'One or more selected products are inactive or unavailable.']);
            }

            $currency = $this->systemOptionsService->currencyCode();

            $subtotalCents = 0;
            $lines = [];
            foreach ($data['items'] as $item) {
                $product = $products->get($item['product_id']);
                $quantityMilli = (int) round((float) $item['quantity'] * 1000);
                $unitPriceCents = (int) round((float) $product->unit_price * 100);
                $lineCents = intdiv(($unitPriceCents * $quantityMilli) + 500, 1000);
                $subtotalCents += $lineCents;

                $lines[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'quantity' => number_format($quantityMilli / 1000, 3, '.', ''),
                    'unit_price' => $product->unit_price,
                    'discount_amount' => '0.00',
                    'tax_rate' => 0,
                    'tax_amount' => 0,
                    'line_total' => number_format($lineCents / 100, 2, '.', ''),
                    'created_by' => auth()->id(),
                    'updated_by' => auth()->id(),
                ];
            }

            $discountCents = (int) round((float) ($data['discount_amount'] ?? 0) * 100);
            if ($discountCents > $subtotalCents) {
                throw ValidationException::withMessages(['discount_amount' => 'Discount cannot exceed the subtotal.']);
            }
            $taxRate = (float) ($data['tax_rate'] ?? config('oms.tax_rate', 0));
            [$lines, $taxCents] = $this->applyTax($lines, $subtotalCents, $discountCents, $taxRate);

            $customer = Customer::query()->where('is_active', true)->findOrFail($data['customer_id']);
            $order = Order::create([
                'order_number' => $this->orderNumbers->next(),
                'customer_id' => $customer->id,
                'assigned_to' => $data['assigned_to'] ?? null,
                'order_date' => $data['order_date'],
                'status' => 'draft',
                'priority' => $data['priority'] ?? 'normal',
                'currency' => $currency,
                'subtotal' => number_format($subtotalCents / 100, 2, '.', ''),
                'discount_amount' => number_format($discountCents / 100, 2, '.', ''),
                'tax_rate' => number_format($taxRate, 4, '.', ''),
                'tax_amount' => number_format($taxCents / 100, 2, '.', ''),
                'total_amount' => number_format(($subtotalCents - $discountCents + $taxCents) / 100, 2, '.', ''),
                'customer_snapshot' => $customer->only(['name', 'email', 'mobile', 'billing_address', 'shipping_address']),
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);
            $order->items()->createMany($lines);
            $this->inventoryService->reserveForOrder($order);

            if (filled($data['notes'] ?? null)) {
                $order->notesHistory()->create([
                    'user_id' => auth()->id(),
                    'created_by' => auth()->id(),
                    'updated_by' => auth()->id(),
                    'body' => trim($data['notes']),
                ]);
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => 'draft',
                'changed_by' => auth()->id(),
                'created_by' => auth()->id(),
                'remarks' => 'Order created',
            ]);

            if ($order->assigned_to) {
                $this->notifyOrderUsers($order, 'order.assigned', 'Order assigned to you', "{$order->order_number} has been assigned to you.", [$order->assigned_to]);
            }

            return $order;
        });
    }

    public function returnCompletedOrder(Order $order, array $requestedItems = []): Order
    {
        return DB::transaction(function () use ($order, $requestedItems): Order {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->status !== 'completed') {
                throw ValidationException::withMessages(['order' => 'Only completed orders can be returned.']);
            }
            $items = $order->items()->orderBy('product_id')->lockForUpdate()->get();
            $requested = collect($requestedItems)->keyBy(fn ($line) => (int) $line['item_id']);
            if ($requested->isEmpty()) {
                $requested = $items->filter(fn ($line) => (float) $line->quantity > (float) $line->returned_quantity)
                    ->mapWithKeys(fn ($line) => [(int) $line->id => ['quantity' => (float) $line->quantity - (float) $line->returned_quantity]]);
            }
            $selected = $items->whereIn('id', $requested->keys());
            if ($selected->count() !== $requested->count()) {
                throw ValidationException::withMessages(['items' => 'One or more selected items do not belong to this order.']);
            }
            $products = Product::withTrashed()->whereIn('id', $selected->pluck('product_id')->unique())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $refundCents = 0;
            foreach ($selected as $item) {
                $quantity = (float) $requested->get((int) $item->id)['quantity'];
                $remaining = (float) $item->quantity - (float) $item->returned_quantity;
                if ($quantity <= 0 || $quantity > $remaining + 0.00001) {
                    throw ValidationException::withMessages(['items' => "Return quantity for {$item->product_name} must be greater than zero and no more than the unreturned quantity."]);
                }
                $product = $products->get($item->product_id);
                if (! $product) {
                    throw ValidationException::withMessages(['items' => 'A product in this order is no longer available.']);
                }
                $stockMilli = (int) round((float) $product->stock_quantity * 1000);
                $quantityMilli = (int) round($quantity * 1000);
                $product->stock_quantity = intdiv($stockMilli + $quantityMilli, 1000);
                $product->updated_by = auth()->id();
                $product->save();
                InventoryMovement::create([
                    'product_id' => $product->id, 'order_id' => $order->id, 'movement_type' => 'return',
                    'quantity_delta' => number_format($quantityMilli / 1000, 3, '.', ''),
                    'quantity_after' => number_format((float) $product->stock_quantity, 3, '.', ''),
                    'reason' => 'Completed order item returned', 'created_by' => auth()->id(),
                ]);
                $item->returned_quantity = number_format((float) $item->returned_quantity + $quantity, 3, '.', '');
                $item->updated_by = auth()->id();
                $item->save();
                $refundCents += (int) round(((float) $item->line_total * 100) * $quantity / (float) $item->quantity);
            }

            $allReturned = $order->items()->get()->every(fn ($item) => (float) $item->returned_quantity >= (float) $item->quantity - 0.00001);
            // Keep the latest return timestamp available for both partial and full returns.
            $order->returned_at = now();
            if ($allReturned) {
                $order->status = 'returned';
            }
            $order->returned_by = auth()->id();
            $order->refund_amount = number_format(((int) round((float) ($order->refund_amount ?? 0) * 100) + $refundCents) / 100, 2, '.', '');
            $order->updated_by = auth()->id();
            $order->save();
            $this->auditLogService->record($order, 'order.returned', null, [
                'order_number' => $order->order_number, 'refund_amount' => number_format($refundCents / 100, 2, '.', ''),
                'currency' => $order->currency, 'returned_by' => auth()->id(), 'returned_item_ids' => $selected->modelKeys(),
                'fully_returned' => $allReturned,
            ]);
            return $order->fresh();
        });
    }

    public function changeStatus(Order $order, string $newStatus, ?string $remarks = null): Order
    {
        return DB::transaction(function () use ($order, $newStatus, $remarks) {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! OrderStatusHelper::canTransition($order->status, $newStatus)) {
                throw ValidationException::withMessages(['status' => "Transition from {$order->status} to {$newStatus} is not allowed."]);
            }

            $user = auth()->user();
            /* Allowing only staff to transition from confirmed to processing and processing to ready */
            // if (OrderStatusHelper::isStaffOnly($user) && ! OrderStatusHelper::isStaffAllowedTransition($order->status, $newStatus)) {
            //     abort(403, 'Staff may only move assigned orders into processing or ready.');
            // }

            if ($newStatus === 'cancelled' && in_array($order->status, ['draft', 'pending', 'confirmed', 'processing', 'ready'], true)) {
                $this->inventoryService->releaseForOrder($order->load('items'));
            } elseif (in_array($newStatus, ['pending', 'confirmed', 'processing', 'ready'], true)) {
                $this->inventoryService->reserveForOrder($order->load('items'));
            }

            $oldStatus = $order->status;
            $order->status = $newStatus;
            $order->updated_by = auth()->id();
            $order->save();

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => $oldStatus,
                'to_status' => $newStatus,
                'changed_by' => auth()->id(),
                'created_by' => auth()->id(),
                'remarks' => $remarks,
            ]);

            $this->notifyOrderUsers(
                $order,
                "order.{$newStatus}",
                "Order {$newStatus}",
                "{$order->order_number} changed from {$oldStatus} to {$newStatus}.",
                [$order->created_by, $order->assigned_to],
            );

            return $order->fresh();
        });
    }

    public function update(Order $order, array $data): Order
    {
        return DB::transaction(function () use ($order, $data) {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! in_array($order->status, ['draft', 'pending'], true)) {
                throw ValidationException::withMessages(['order' => 'Only draft or pending orders can be edited.']);
            }

            $previousAssigneeId = $order->assigned_to ? (int) $order->assigned_to : null;

            $previousItems = $order->items()->get(['product_id', 'product_name', 'sku', 'quantity', 'unit_price', 'line_total']);
            if (isset($data['customer_id'])) {
                $customer = Customer::query()->where('is_active', true)->findOrFail($data['customer_id']);
                $data['customer_snapshot'] = $customer->only(['name', 'email', 'mobile', 'billing_address', 'shipping_address']);
            }

            $subtotalCents = (int) round((float) $order->subtotal * 100);
            if (isset($data['items'])) {
                $productIds = collect($data['items'])->pluck('product_id')
                    ->merge($previousItems->pluck('product_id'))
                    ->unique()
                    ->sort()
                    ->values();
                $products = Product::withTrashed()
                    ->whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($data['items'] as $item) {
                    $product = $products->get($item['product_id']);
                    if (! $product || ! $product->is_active || $product->trashed()) {
                        throw ValidationException::withMessages(['items' => 'One or more selected products are inactive or unavailable.']);
                    }
                }

                $lines = [];
                $subtotalCents = 0;
                foreach ($data['items'] as $item) {
                    $product = $products->get($item['product_id']);
                    $quantityMilli = (int) round((float) $item['quantity'] * 1000);
                    $unitPriceCents = (int) round((float) $product->unit_price * 100);
                    $lineCents = intdiv(($unitPriceCents * $quantityMilli) + 500, 1000);
                    $subtotalCents += $lineCents;
                    $lines[] = [
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'sku' => $product->sku,
                        'quantity' => number_format($quantityMilli / 1000, 3, '.', ''),
                        'unit_price' => $product->unit_price,
                        'discount_amount' => '0.00',
                        'tax_rate' => 0,
                        'tax_amount' => '0.00',
                        'line_total' => number_format($lineCents / 100, 2, '.', ''),
                        'created_by' => auth()->id(),
                        'updated_by' => auth()->id(),
                    ];
                }

                $order->items()->delete();
                $order->items()->createMany($lines);
                $this->inventoryService->replaceOrderReservation($order, $lines);
                $data['subtotal'] = number_format($subtotalCents / 100, 2, '.', '');
                unset($data['items']);
                $order->itemsUpdated = true;
                $order->previousItems = $previousItems->toArray();
            }

            $discountCents = (int) round((float) ($data['discount_amount'] ?? $order->discount_amount) * 100);
            $taxRate = (float) ($data['tax_rate'] ?? $order->tax_rate ?? config('oms.tax_rate', 0));
            if ($discountCents > $subtotalCents) {
                throw ValidationException::withMessages(['discount_amount' => 'Discount cannot exceed the subtotal.']);
            }
            $data['currency'] = $this->systemOptionsService->currencyCode();
            $data['discount_amount'] = number_format($discountCents / 100, 2, '.', '');
            $taxCents = (int) round(($subtotalCents - $discountCents) * $taxRate / 100);
            $storedLines = $order->items()->get();
            if ($storedLines->isNotEmpty()) {
                [$pricedLines] = $this->applyTax($storedLines->map(fn ($item) => [
                    'id' => $item->id,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'line_total' => $item->line_total,
                    'discount_amount' => $item->discount_amount,
                    'tax_rate' => $item->tax_rate,
                    'tax_amount' => $item->tax_amount,
                ])->all(), $subtotalCents, $discountCents, $taxRate);
                foreach ($pricedLines as $line) {
                    $order->items()->whereKey($line['id'])->update([
                        'discount_amount' => $line['discount_amount'],
                        'tax_rate' => $line['tax_rate'],
                        'tax_amount' => $line['tax_amount'],
                        'line_total' => $line['line_total'],
                    ]);
                }
            }
            $data['tax_rate'] = number_format($taxRate, 4, '.', '');
            $data['tax_amount'] = number_format($taxCents / 100, 2, '.', '');
            $data['total_amount'] = number_format(($subtotalCents - $discountCents + $taxCents) / 100, 2, '.', '');

            $data['updated_by'] = auth()->id();
            $order->update($data);

            $newAssigneeId = $order->assigned_to ? (int) $order->assigned_to : null;
            if (array_key_exists('assigned_to', $data) && $newAssigneeId && $newAssigneeId !== $previousAssigneeId) {
                $this->notifyOrderUsers(
                    $order,
                    'order.assigned',
                    'Order assigned to you',
                    "{$order->order_number} has been assigned to you.",
                    [$newAssigneeId],
                );
            }

            return $order->fresh();
        });
    }

    public function delete(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! in_array($order->status, ['draft', 'pending'], true)) {
                throw ValidationException::withMessages(['order' => 'Only draft or pending orders can be deleted. Cancel active orders first.']);
            }

            $this->inventoryService->releaseForOrder($order->load('items'));
            $order->deleted_by = $order->updated_by = auth()->id();
            $order->save();
            $order->delete();
        });
    }

    public function assign(Order $order, ?int $assignedUserId): Order
    {
        return DB::transaction(function () use ($order, $assignedUserId) {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $order->assigned_to = $assignedUserId;
            $order->updated_by = auth()->id();
            $order->save();
            if ($assignedUserId) {
                $this->notifyOrderUsers(
                    $order,
                    'order.assigned',
                    'Order assigned to you',
                    "{$order->order_number} has been assigned to you.",
                    [$assignedUserId],
                );
            }

            return $order->fresh();
        });
    }

    private function notifyOrderUsers(Order $order, string $action, string $title, string $message, array $recipientIds): void
    {
        Event::dispatch(new OrderActivityOccurred($order, $action, $title, $message, $recipientIds));
    }

    private function applyTax(array $lines, int $subtotalCents, int $discountCents, float $taxRate): array
    {
        $taxTotal = (int) round(($subtotalCents - $discountCents) * $taxRate / 100);
        $distributedTax = 0;
        $distributedDiscount = 0;
        $last = count($lines) - 1;

        foreach ($lines as $index => &$line) {
            $grossCents = isset($line['quantity'], $line['unit_price'])
                ? (int) round((float) $line['quantity'] * (float) $line['unit_price'] * 100)
                : (int) round((float) $line['line_total'] * 100);
            $lineDiscount = $index === $last
                ? $discountCents - $distributedDiscount
                : intdiv($discountCents * $grossCents, max(1, $subtotalCents));
            $distributedDiscount += $lineDiscount;
            $lineTax = $index === $last
                ? $taxTotal - $distributedTax
                : (int) floor(max(0, $grossCents - $lineDiscount) * $taxRate / 100);
            $distributedTax += $lineTax;
            $line['discount_amount'] = number_format($lineDiscount / 100, 2, '.', '');
            $line['tax_rate'] = number_format($taxRate, 4, '.', '');
            $line['tax_amount'] = number_format($lineTax / 100, 2, '.', '');
            $line['line_total'] = number_format(($grossCents - $lineDiscount + $lineTax) / 100, 2, '.', '');
        }
        unset($line);

        return [$lines, $taxTotal];
    }
}
