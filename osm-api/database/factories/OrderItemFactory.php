<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    public function definition(): array
    {
        $unitPrice = fake()->randomFloat(2, 50, 10000);
        $quantity = fake()->numberBetween(1, 20);
        $lineTotal = round($unitPrice * $quantity, 2);

        return [
            'order_id' => Order::factory(),
            'product_id' => \App\Models\Product::factory(),
            'product_name' => fake()->words(3, true),
            'sku' => 'SKU-'.fake()->unique()->numerify('######'),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'discount_amount' => 0,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'line_total' => $lineTotal,
        ];
    }
}
