<?php

namespace App\Models;

use App\Models\Concerns\TracksUserChanges;
use App\Support\OrderStatusHelper;
use Illuminate\Database\Eloquent\Casts\Attribute;
use App\Observers\OrderObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(OrderObserver::class)]
class Order extends Model
{
    public bool $itemsUpdated = false;

    public array $previousItems = [];

    use HasFactory;
    use SoftDeletes;
    use TracksUserChanges;

    protected $fillable = ['order_number', 'customer_id', 'assigned_to', 'order_date', 'status', 'priority', 'currency', 'subtotal', 'discount_amount', 'tax_rate', 'tax_amount', 'total_amount', 'customer_snapshot', 'notes', 'returned_at', 'returned_by', 'refund_amount', 'created_by', 'updated_by', 'deleted_by'];

    protected $appends = ['allowed_next_statuses', 'currency_symbol', 'locale'];

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            $order->currency = strtoupper((string) config('oms.currency', 'INR'));
        });
    }

    protected function casts(): array
    {
        return ['order_date' => 'datetime', 'returned_at' => 'datetime', 'customer_snapshot' => 'array', 'subtotal' => 'decimal:2', 'discount_amount' => 'decimal:2', 'tax_rate' => 'decimal:4', 'tax_amount' => 'decimal:2', 'total_amount' => 'decimal:2', 'refund_amount' => 'decimal:2'];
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

    protected function allowedNextStatuses(): Attribute
    {
        return Attribute::make(
            get: fn () => OrderStatusHelper::allowedNextStatuses((string) ($this->status ?? ''), auth()->user()),
        );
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

    public function latestStatusHistory(): HasOne
    {
        return $this->hasOne(OrderStatusHistory::class)->latestOfMany();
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
