<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderNote;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderNumberService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $customers = Customer::query()->get();
        $products = Product::query()->get();
        $users = User::query()->get();
        $orderNumbers = app(OrderNumberService::class);
        $existingOrders = Order::withTrashed()->count();
        $remaining = max(0, 500 - $existingOrders);
        $statuses = ['draft', 'pending', 'confirmed', 'processing', 'ready', 'completed', 'cancelled'];
        $statusPaths = [
            'draft' => ['draft'],
            'pending' => ['draft', 'pending'],
            'confirmed' => ['draft', 'pending', 'confirmed'],
            'processing' => ['draft', 'pending', 'confirmed', 'processing'],
            'ready' => ['draft', 'pending', 'confirmed', 'processing', 'ready'],
            'completed' => ['draft', 'pending', 'confirmed', 'processing', 'ready', 'completed'],
            'cancelled' => ['draft', 'cancelled'],
        ];
        $priorities = ['low', 'normal', 'high', 'urgent'];

        for ($index = 0; $index < $remaining; $index++) {
            $customer = $customers[$index % $customers->count()];
            $product = $products[$index % $products->count()];
            $user = $users[$index % $users->count()];
            $status = $statuses[$index % count($statuses)];
            $quantity = ($index % 5) + 1;
            $subtotal = round((float) $product->unit_price * $quantity, 2);
            $date = now()->subDays($index % 365)->subMinutes($index);

            DB::transaction(function () use ($index, $orderNumbers, $customer, $product, $user, $status, $statusPaths, $priorities, $quantity, $subtotal, $date) {
                $order = Order::create([
                    'order_number' => $orderNumbers->next(),
                    'customer_id' => $customer->id,
                    'assigned_to' => $user->id,
                    'order_date' => $date,
                    'status' => $status,
                    'priority' => $priorities[$index % count($priorities)],
                    'currency' => config('oms.currency', 'INR'),
                    'subtotal' => $subtotal,
                    'discount_amount' => 0,
                    'tax_amount' => 0,
                    'total_amount' => $subtotal,
                    'customer_snapshot' => $customer->only(['name', 'email', 'mobile', 'billing_address', 'shipping_address']),
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]);
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'quantity' => $quantity,
                    'unit_price' => $product->unit_price,
                    'discount_amount' => 0,
                    'tax_rate' => 0,
                    'tax_amount' => 0,
                    'line_total' => $subtotal,
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]);
                $previousStatus = null;
                foreach ($statusPaths[$status] as $nextStatus) {
                    OrderStatusHistory::create([
                        'order_id' => $order->id,
                        'from_status' => $previousStatus,
                        'to_status' => $nextStatus,
                        'changed_by' => $user->id,
                        'remarks' => 'Seeded assessment history',
                        'created_by' => $user->id,
                    ]);
                    $previousStatus = $nextStatus;
                }
                OrderNote::create([
                    'order_id' => $order->id,
                    'user_id' => $user->id,
                    'body' => 'Sample order note for assessment data.',
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]);
            });
        }
    }
}
