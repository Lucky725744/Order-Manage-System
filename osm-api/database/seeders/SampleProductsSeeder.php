<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SampleProductsSeeder extends Seeder
{
    public function run(): void
    {
        $activeCount = Product::query()->where('is_active', true)->count();
        $count = max(0, 50 - $activeCount);
        $creatorId = User::query()->value('id');
        $prefix = 'SKU-';

        if ($count === 0) {
            $this->command?->info('Product seed skipped: the database already has at least 50 active products.');
            return;
        }

        DB::transaction(function () use ($count, $creatorId, $prefix) {
            $nextSequence = Product::withTrashed()->count() + 1;

            $created = 0;
            $offset = 0;

            while ($created < $count) {
                $sku = sprintf('%s%06d', $prefix, $nextSequence + $offset);
                $offset++;

                $factory = Product::factory();

                if ($created % 5 === 0) {
                    $factory = $factory->lowStock();
                }

                $attributes = $factory->make([
                    'sku' => $sku,
                    'is_active' => true,
                    'created_by' => $creatorId,
                    'updated_by' => $creatorId,
                ])->getAttributes();

                $exists = Product::query()
                    ->withTrashed()
                    ->where(function ($query) use ($sku, $attributes) {
                        $query->where('sku', $sku)
                            ->orWhere('name', $attributes['name']);
                    })
                    ->exists();

                if ($exists) {
                    continue;
                }

                Product::query()->create($attributes);
                $created++;
            }
        });

        $this->command?->info("Created {$count} active sample products.");
    }
}
