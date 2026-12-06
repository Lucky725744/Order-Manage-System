<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IdentifierSequence extends Model
{
    protected $primaryKey = 'name';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['name', 'next_value'];

    protected function casts(): array
    {
        return ['next_value' => 'integer'];
    }
}
