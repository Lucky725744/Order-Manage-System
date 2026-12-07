<?php

namespace App\Models;

use App\Models\Concerns\TracksUserChanges;
use App\Observers\InventoryMovementObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy(InventoryMovementObserver::class)]
class InventoryMovement extends Model
{
    use TracksUserChanges;

    protected $fillable = ['product_id', 'order_id', 'movement_type', 'quantity_delta', 'quantity_after', 'reason', 'created_by', 'updated_by', 'deleted_by'];

    protected function casts(): array
    {
        return ['quantity_delta' => 'decimal:3', 'quantity_after' => 'decimal:3'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }
}
