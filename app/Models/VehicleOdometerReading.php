<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleOdometerReading extends Model
{
    protected $fillable = [
        'odometer_km',
        'recorded_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'odometer_km' => 'integer',
            'recorded_at' => 'date',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
