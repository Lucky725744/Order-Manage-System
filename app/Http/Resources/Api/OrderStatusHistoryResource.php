<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderStatusHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'from_status' => $this->from_status,
            'to_status' => $this->to_status,
            'remarks' => $this->remarks,
            'changed_by' => $this->changed_by,
            'changedBy' => UserResource::make($this->whenLoaded('changedBy')),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
