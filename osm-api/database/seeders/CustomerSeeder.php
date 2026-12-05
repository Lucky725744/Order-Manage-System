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
        $count = 25;
        $creatorId = User::query()->value('id');
        $prefix = 'CUS-';

        DB::transaction(function () use ($count, $creatorId, $prefix) {
            $latestNumber = Customer::query()
                ->withTrashed()
                ->where('customer_number', 'regexp', '^'.$prefix.'[0-9]+$')
                ->orderByRaw('CAST(SUBSTRING(customer_number, ?) AS UNSIGNED) DESC', [strlen($prefix) + 1])
                ->value('customer_number');

            $nextSequence = 1;

            if ($latestNumber && preg_match('/^'.preg_quote($prefix, '/').'(\d+)$/', $latestNumber, $matches)) {
                $nextSequence = ((int) $matches[1]) + 1;
            }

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