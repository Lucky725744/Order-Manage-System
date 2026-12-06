<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        $cities = [
            ['city' => 'New Delhi', 'state' => 'Delhi', 'postal_code' => '110001'],
            ['city' => 'Gurugram', 'state' => 'Haryana', 'postal_code' => '122001'],
            ['city' => 'Bengaluru', 'state' => 'Karnataka', 'postal_code' => '560001'],
            ['city' => 'Mumbai', 'state' => 'Maharashtra', 'postal_code' => '400001'],
            ['city' => 'Pune', 'state' => 'Maharashtra', 'postal_code' => '411001'],
            ['city' => 'Hyderabad', 'state' => 'Telangana', 'postal_code' => '500001'],
            ['city' => 'Jaipur', 'state' => 'Rajasthan', 'postal_code' => '302001'],
            ['city' => 'Noida', 'state' => 'Uttar Pradesh', 'postal_code' => '201301'],
        ];

        $location = fake()->randomElement($cities);
        $billingAddress = [
            'line1' => fake()->streetAddress(),
            'line2' => fake()->secondaryAddress(),
            'city' => $location['city'],
            'state' => $location['state'],
            'postal_code' => $location['postal_code'],
            'country' => 'India',
        ];

        return [
            'customer_number' => 'CUS-'.str_pad((string) fake()->unique()->numberBetween(1, 999999), 6, '0', STR_PAD_LEFT),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'mobile' => '+91'.fake()->numerify('9#########'),
            'company_name' => fake()->company(),
            'billing_address' => $billingAddress,
            'shipping_address' => $billingAddress,
            'is_active' => fake()->boolean(90),
        ];
    }
}