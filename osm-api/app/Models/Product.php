<?php

namespace App\Models;

use App\Models\Concerns\TracksUserChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;
    use TracksUserChanges;

    protected $fillable = ['sku', 'name', 'description', 'unit_price', 'currency', 'stock_quantity', 'is_active', 'created_by', 'updated_by', 'deleted_by'];

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2', 'stock_quantity' => 'decimal:3', 'is_active' => 'boolean'];
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }
}
