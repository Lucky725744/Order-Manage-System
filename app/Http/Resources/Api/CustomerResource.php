<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_number' => $this->customer_number,
            'name' => $this->name,
            'email' => $this->email,
            'mobile' => $this->mobile,
            'company_name' => $this->company_name,
            'billing_address' => $this->billing_address,
            'shipping_address' => $this->shipping_address,
            'is_active' => (bool) $this->is_active,
            'orders_count' => $this->when(isset($this->orders_count), $this->orders_count),
            'pending_orders_count' => $this->when(isset($this->pending_orders_count), $this->pending_orders_count),
            'completed_orders_count' => $this->when(isset($this->completed_orders_count), $this->completed_orders_count),
            'cancelled_orders_count' => $this->when(isset($this->cancelled_orders_count), $this->cancelled_orders_count),
            'total_order_value' => $this->when(isset($this->total_order_value), $this->total_order_value),
            'currency' => $this->when(isset($this->currency), $this->currency),
            'currency_symbol' => $this->when(isset($this->currency_symbol), $this->currency_symbol),
            'locale' => $this->when(isset($this->locale), $this->locale),
            'orders' => OrderResource::collection($this->whenLoaded('orders')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
