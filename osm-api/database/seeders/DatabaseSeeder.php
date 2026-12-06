<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AccessControlSeeder::class,
            SampleUsersSeeder::class,
            CustomerSeeder::class,
            SampleProductsSeeder::class,
            OrderSeeder::class,
        ]);
    }
}
