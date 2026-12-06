<?php

namespace App\Services;

use App\Models\IdentifierSequence;
use Illuminate\Support\Facades\DB;

class IdentifierSequenceService
{
    public function next(string $name, int $initialValue = 1): int
    {
        if (! DB::transactionLevel()) {
            throw new \LogicException('Identifier sequences must be allocated inside a transaction.');
        }

        $now = now();
        IdentifierSequence::query()->toBase()->insertOrIgnore([
            'name' => $name,
            'next_value' => $initialValue,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $sequence = IdentifierSequence::query()->whereKey($name)->lockForUpdate()->firstOrFail();
        $allocated = $sequence->next_value;
        $sequence->next_value++;
        $sequence->save();

        return $allocated;
    }
}
