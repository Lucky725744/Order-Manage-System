<?php

namespace App\Models;

use App\Models\Concerns\TracksUserChanges;
use App\Observers\OrderNoteObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(OrderNoteObserver::class)]
class OrderNote extends Model
{
    use HasFactory;
    use SoftDeletes;
    use TracksUserChanges;

    protected $fillable = ['order_id', 'user_id', 'body', 'created_by', 'updated_by', 'deleted_by'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }
}
