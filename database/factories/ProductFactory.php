<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $catalog = [
            ['name' => 'iPhone 16 Pro', 'price' => 119900.00, 'desc' => 'Flagship smartphone with titanium frame and high-refresh OLED display.'],
            ['name' => 'MacBook Air M4', 'price' => 99900.00, 'desc' => 'Lightweight laptop for everyday development and productivity.'],
            ['name' => 'Wireless Noise-Cancelling Earphone', 'price' => 14999.00, 'desc' => 'Active noise-cancelling wireless earphones with charging case.'],
            ['name' => 'Mechanical Wireless Keyboard', 'price' => 7499.00, 'desc' => 'Compact tactile keyboard with Bluetooth and USB-C support.'],
            ['name' => '27-inch 4K IPS Monitor', 'price' => 28999.00, 'desc' => 'High-resolution desktop monitor with USB-C hub and adjustable stand.'],
            ['name' => 'USB-C Multiport Hub', 'price' => 3499.00, 'desc' => 'Adapter with HDMI 4K, Ethernet, card reader, and USB 3.2 ports.'],
            ['name' => '1TB NVMe Portable SSD', 'price' => 8999.00, 'desc' => 'High-speed external solid-state drive for backups and media.'],
            ['name' => '65W GaN Fast Charger', 'price' => 2499.00, 'desc' => 'Compact dual-port fast charger for laptops and phones.'],
            ['name' => 'Ergonomic Wireless Mouse', 'price' => 4299.00, 'desc' => 'Rechargeable ergonomic mouse with precision tracking.'],
            ['name' => 'Smartwatch Fitness Edition', 'price' => 16999.00, 'desc' => 'Water-resistant smartwatch with heart-rate and workout tracking.'],
        ];

        $item = fake()->randomElement($catalog);

        return [
            'sku' => 'SKU-'.str_pad((string) fake()->unique()->numberBetween(1, 999999), 6, '0', STR_PAD_LEFT),
            'name' => $item['name'].' #'.fake()->unique()->numberBetween(10, 99),
            'description' => $item['desc'],
            'unit_price' => $item['price'],
            'currency' => strtoupper((string) config('oms.currency', 'INR')),
            'stock_quantity' => fake()->numberBetween(15, 250),
            'is_active' => fake()->boolean(90),
        ];
    }

    public function lowStock(): static
    {
        return $this->state(fn () => [
            'stock_quantity' => fake()->numberBetween(0, Product::LOW_STOCK_THRESHOLD),
        ]);
    }
}