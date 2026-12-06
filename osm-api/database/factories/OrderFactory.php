<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 100, 50000);
        $discount = fake()->randomFloat(2, 0, min($subtotal, 2500));
        $taxRate = fake()->randomElement([0, 5, 12, 18]);
        $tax = round(($subtotal - $discount) * $taxRate / 100, 2);

        return [
            'order_number' => 'FACT-'.Str::upper(Str::random(12)),
            'customer_id' => Customer::factory(),
            'assigned_to' => User::factory(),
            'order_date' => fake()->dateTimeBetween('-1 year'),
            'status' => fake()->randomElement(['draft', 'pending', 'confirmed', 'processing', 'ready', 'completed', 'cancelled']),
            'priority' => fake()->randomElement(['low', 'normal', 'high', 'urgent']),
            'currency' => config('oms.currency', 'INR'),
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'tax_rate' => $taxRate,
            'tax_amount' => $tax,
            'total_amount' => $subtotal - $discount + $tax,
            'customer_snapshot' => [],
        ];
    }
}
