<?php

namespace App\Services;

use App\Models\IdentifierSequence;
use App\Models\Order;

class OrderNumberService
{
    public function __construct(private readonly IdentifierSequenceService $sequences) {}

    public function next(): string
    {
        $timezone = config('app.timezone', 'Asia/Kolkata');
        $datePart = now($timezone)->format('Ymd');
        $prefix = "ORD-{$datePart}-";
        $sequenceName = 'order-'.$datePart;
        $initial = 1;

        if (! IdentifierSequence::query()->whereKey($sequenceName)->exists()) {
            $lastOrderNumber = Order::withTrashed()->where('order_number', 'like', $prefix.'%')->max('order_number');
            if ($lastOrderNumber) {
                $initial = (int) substr($lastOrderNumber, strlen($prefix)) + 1;
            }
        }

        return $prefix.str_pad((string) $this->sequences->next($sequenceName, $initial), 6, '0', STR_PAD_LEFT);
    }
}
