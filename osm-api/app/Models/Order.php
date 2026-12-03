<?php

namespace App\Models;

use App\Models\Concerns\TracksUserChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;
    use TracksUserChanges;

    protected $fillable = ['order_number', 'customer_id', 'assigned_to', 'order_date', 'status', 'priority', 'currency', 'subtotal', 'discount_amount', 'tax_amount', 'total_amount', 'customer_snapshot', 'notes', 'created_by', 'updated_by', 'deleted_by'];

    protected function casts(): array
    {
        return ['order_date' => 'datetime', 'customer_snapshot' => 'array', 'subtotal' => 'decimal:2', 'discount_amount' => 'decimal:2', 'tax_amount' => 'decimal:2', 'total_amount' => 'decimal:2'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to')->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at');
    }

    public function notesHistory(): HasMany
    {
        return $this->hasMany(OrderNote::class)->latest();
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }
}
