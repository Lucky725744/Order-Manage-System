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
        $count = 30;
        $creatorId = User::query()->value('id');
        $prefix = 'SKU-';

        DB::transaction(function () use ($count, $creatorId, $prefix) {
            $latestSku = Product::query()
                ->withTrashed()
                ->where('sku', 'regexp', '^'.$prefix.'[0-9]+$')
                ->orderByRaw('CAST(SUBSTRING(sku, ?) AS UNSIGNED) DESC', [strlen($prefix) + 1])
                ->value('sku');

            $nextSequence = 1;

            if ($latestSku && preg_match('/^'.preg_quote($prefix, '/').'(\d+)$/', $latestSku, $matches)) {
                $nextSequence = ((int) $matches[1]) + 1;
            }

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
    }
}