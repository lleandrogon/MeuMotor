<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VehicleType extends Model
{
    protected $fillable = [
        'name',
        'slug',
    ];

    public function makes(): HasMany
    {
        return $this->hasMany(VehicleMake::class);
    }
}
