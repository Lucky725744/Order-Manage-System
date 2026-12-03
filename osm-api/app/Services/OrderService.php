<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    private const TRANSITIONS = [
        'draft' => ['pending', 'cancelled'], 'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['processing', 'cancelled'], 'processing' => ['ready', 'cancelled'],
        'ready' => ['completed', 'cancelled'], 'completed' => [], 'cancelled' => [],
    ];

    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function create(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $products = Product::query()
                ->whereIn('id', collect($data['items'])->pluck('product_id'))
                ->where('is_active', true)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($data['items'])) {
                throw ValidationException::withMessages(['items' => 'One or more products are unavailable.']);
            }

            $currencies = $products->map(fn (Product $product) => strtoupper($product->currency))->unique()->values();
            if ($currencies->count() !== 1 || (isset($data['currency']) && strtoupper($data['currency']) !== $currencies[0])) {
                throw ValidationException::withMessages(['currency' => 'All order products must use the order currency.']);
            }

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

            $customer = Customer::findOrFail($data['customer_id']);
            $order = Order::create([
                'order_number' => $data['order_number'],
                'customer_id' => $customer->id,
                'assigned_to' => $data['assigned_to'] ?? null,
                'order_date' => $data['order_date'],
                'status' => 'draft',
                'priority' => $data['priority'] ?? 'normal',
                'currency' => $currencies[0],
                'subtotal' => number_format($subtotalCents / 100, 2, '.', ''),
                'discount_amount' => number_format($discountCents / 100, 2, '.', ''),
                'tax_amount' => '0.00',
                'total_amount' => number_format(($subtotalCents - $discountCents) / 100, 2, '.', ''),
                'customer_snapshot' => $customer->only(['name', 'email', 'phone', 'billing_address', 'shipping_address']),
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);
            $order->items()->createMany($lines);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => 'draft',
                'changed_by' => auth()->id(),
                'created_by' => auth()->id(),
                'remarks' => 'Order created',
            ]);

            $this->auditLogService->record($order, 'order.created', null, [
                'order_number' => $order->order_number,
                'customer_id' => $order->customer_id,
                'status' => $order->status,
                'total_amount' => $order->total_amount,
            ]);

            return $order;
        });
    }

    public function changeStatus(Order $order, string $newStatus, ?string $remarks = null): Order
    {
        return DB::transaction(function () use ($order, $newStatus, $remarks) {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! in_array($newStatus, self::TRANSITIONS[$order->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => "Transition from {$order->status} to {$newStatus} is not allowed."]);
            }

            $user = auth()->user();
            if ($user->hasRole('staff') && ! in_array([$order->status, $newStatus], [['confirmed', 'processing'], ['processing', 'ready']], true)) {
                abort(403, 'Staff may only move assigned orders into processing or ready.');
            }

            if ($newStatus === 'confirmed') {
                $this->inventoryService->reserveForOrder($order->load('items'));
            } elseif ($newStatus === 'cancelled' && in_array($order->status, ['confirmed', 'processing', 'ready'], true)) {
                $this->inventoryService->releaseForOrder($order->load('items'));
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

            $this->auditLogService->record($order, 'order.status_changed', ['status' => $oldStatus], [
                'status' => $newStatus,
                'remarks' => $remarks,
            ]);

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

            $before = $order->only(['customer_id', 'assigned_to', 'order_date', 'priority', 'discount_amount', 'total_amount']);
            if (isset($data['customer_id'])) {
                $customer = Customer::findOrFail($data['customer_id']);
                $data['customer_snapshot'] = $customer->only(['name', 'email', 'phone', 'billing_address', 'shipping_address']);
            }

            if (isset($data['discount_amount'])) {
                $subtotalCents = (int) round((float) $order->subtotal * 100);
                $discountCents = (int) round((float) $data['discount_amount'] * 100);
                $taxCents = (int) round((float) $order->tax_amount * 100);
                if ($discountCents > $subtotalCents) {
                    throw ValidationException::withMessages(['discount_amount' => 'Discount cannot exceed the subtotal.']);
                }
                $data['total_amount'] = number_format(($subtotalCents - $discountCents + $taxCents) / 100, 2, '.', '');
            }

            $data['updated_by'] = auth()->id();
            $order->update($data);
            $this->auditLogService->record($order, 'order.updated', $before, $order->fresh()->only(array_keys($before)));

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

            $before = $order->only(['status', 'total_amount']);
            $order->deleted_by = $order->updated_by = auth()->id();
            $order->save();
            $order->delete();
            $this->auditLogService->record($order, 'order.deleted', $before, null);
        });
    }

    public function assign(Order $order, ?int $assignedUserId): Order
    {
        return DB::transaction(function () use ($order, $assignedUserId) {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $before = ['assigned_to' => $order->assigned_to];
            $order->assigned_to = $assignedUserId;
            $order->updated_by = auth()->id();
            $order->save();
            $this->auditLogService->record($order, 'order.assigned', $before, ['assigned_to' => $order->assigned_to]);

            return $order->fresh();
        });
    }
}
