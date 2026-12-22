<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    protected $fillable = [
        'nickname',
        'make',
        'model',
        'vehicle_type_id',
        'vehicle_model_id',
        'year',
        'current_odometer_km',
        'photo_path',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'current_odometer_km' => 'integer',
            'vehicle_type_id' => 'integer',
            'vehicle_model_id' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(VehicleExpense::class);
    }

    public function maintenanceReminders(): HasMany
    {
        return $this->hasMany(MaintenanceReminder::class);
    }

    public function odometerReadings(): HasMany
    {
        return $this->hasMany(VehicleOdometerReading::class);
    }

    public function vehicleModel(): BelongsTo
    {
        return $this->belongsTo(VehicleModel::class);
    }

    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }

    public function updateOdometerFromExpense(?int $reading): void
    {
        if ($reading === null) {
            return;
        }

        static::query()
            ->whereKey($this->getKey())
            ->where(function ($query) use ($reading) {
                $query->whereNull('current_odometer_km')
                    ->orWhere('current_odometer_km', '<', $reading);
            })
            ->update(['current_odometer_km' => $reading]);

        $this->refresh();
    }
}
