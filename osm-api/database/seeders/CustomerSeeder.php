<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $count = max(0, 100 - Customer::withTrashed()->count());
        $creatorId = User::query()->value('id');
        $prefix = 'CUS-';

        DB::transaction(function () use ($count, $creatorId, $prefix) {
            $nextSequence = Customer::withTrashed()->count() + 1;
            for ($i = 0; $i < $count; $i++) {
                $customerNumber = sprintf('%s%06d', $prefix, $nextSequence + $i);

                Customer::factory()->create([
                    'customer_number' => $customerNumber,
                    'created_by' => $creatorId,
                    'updated_by' => $creatorId,
                ]);
            }
        });
    }
}
