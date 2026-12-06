<?php

namespace App\Models;

use App\Observers\PermissionObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use App\Models\Concerns\TracksUserChanges;
use App\Models\Concerns\GeneratesSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(PermissionObserver::class)]
class Permission extends Model
{
    use SoftDeletes;
    use TracksUserChanges;
    use GeneratesSlug;

    protected $fillable = ['name', 'description', 'created_by', 'updated_by', 'deleted_by'];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }
}
