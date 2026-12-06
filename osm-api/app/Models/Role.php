<?php

namespace App\Models;

use App\Models\Concerns\TracksUserChanges;
use App\Models\Concerns\GeneratesSlug;
use App\Observers\RoleObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(RoleObserver::class)]
class Role extends Model
{
    use SoftDeletes;
    use TracksUserChanges;
    use GeneratesSlug;

    protected $fillable = ['name', 'description', 'created_by', 'updated_by', 'deleted_by'];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class)->withTimestamps();
    }
}
