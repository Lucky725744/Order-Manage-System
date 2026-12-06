<?php

namespace App\Models;

use App\Models\Concerns\TracksUserChanges;
use App\Observers\CustomerObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(CustomerObserver::class)]
class Customer extends Model
{
    use HasFactory;
    use SoftDeletes;
    use TracksUserChanges;

    protected $fillable = ['customer_number', 'name', 'email', 'mobile', 'company_name', 'billing_address', 'shipping_address', 'is_active', 'created_by', 'updated_by', 'deleted_by'];

    protected function casts(): array
    {
        return ['billing_address' => 'array', 'shipping_address' => 'array', 'is_active' => 'boolean'];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}