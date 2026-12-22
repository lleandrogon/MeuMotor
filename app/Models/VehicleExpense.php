<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VehicleExpense extends Model
{
    protected $fillable = [
        'category',
        'description',
        'amount',
        'occurred_at',
        'odometer_km',
        'liters',
        'is_full_tank',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'occurred_at' => 'date',
            'odometer_km' => 'integer',
            'liters' => 'decimal:3',
            'is_full_tank' => 'boolean',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(VehicleExpenseAttachment::class);
    }
}
