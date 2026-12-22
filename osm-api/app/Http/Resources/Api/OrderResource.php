<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'customer_id' => $this->customer_id,
            'assigned_to' => $this->assigned_to,
            'order_date' => $this->order_date?->toISOString(),
            'status' => $this->status,
            'allowed_next_statuses' => $this->allowed_next_statuses,
            'priority' => $this->priority,
            'currency' => $this->currency,
            'currency_symbol' => $this->currency_symbol,
            'locale' => $this->locale,
            'subtotal' => $this->subtotal,
            'discount_amount' => $this->discount_amount,
            'tax_rate' => $this->tax_rate,
            'tax_amount' => $this->tax_amount,
            'total_amount' => $this->total_amount,
            'returned_at' => $this->returned_at?->toISOString(),
            'refund_amount' => $this->refund_amount,
            'customer_snapshot' => $this->customer_snapshot,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'customer' => CustomerResource::make($this->whenLoaded('customer')),
            'assignedTo' => UserResource::make($this->whenLoaded('assignedTo')),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'latest_status_history' => OrderStatusHistoryResource::make($this->whenLoaded('latestStatusHistory')),
        ];
    }
}
