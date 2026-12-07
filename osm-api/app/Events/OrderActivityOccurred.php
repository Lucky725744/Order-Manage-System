<?php

namespace App\Events;

use App\Models\Order;

class OrderActivityOccurred
{
    public function __construct(
        public readonly Order $order,
        public readonly string $action,
        public readonly string $title,
        public readonly string $message,
        public readonly array $recipientIds,
    ) {}
}
