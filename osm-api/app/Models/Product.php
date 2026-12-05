<?php

namespace App\Models;

use App\Models\Concerns\TracksUserChanges;
use App\Observers\ProductObserver;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;

#[ObservedBy(ProductObserver::class)]
class Product extends Model
{
    public const LOW_STOCK_THRESHOLD = 10;

    use SoftDeletes;
    use TracksUserChanges;
    use HasFactory;

    protected $fillable = ['sku', 'name', 'description', 'unit_price', 'currency', 'stock_quantity', 'is_active', 'created_by', 'updated_by', 'deleted_by'];

    protected $appends = ['currency_symbol', 'locale'];

    protected static function booted(): void
    {
        static::creating(function (Product $product): void {
            $product->currency = strtoupper((string) config('oms.currency', 'INR'));
        });
    }

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2', 'stock_quantity' => 'decimal:3', 'is_active' => 'boolean'];
    }

    protected function currency(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => strtoupper((string) config('oms.currency', $value ?: 'INR')),
        );
    }

    protected function currencySymbol(): Attribute
    {
        return Attribute::make(
            get: fn () => (string) config('oms.currency_symbol', '₹'),
        );
    }

    protected function locale(): Attribute
    {
        return Attribute::make(
            get: fn () => (string) config('oms.locale', 'en-IN'),
        );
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
