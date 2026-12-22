<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceReminder extends Model
{
    public const UPCOMING_DAYS = 30;

    public const UPCOMING_KILOMETERS = 500;

    protected $fillable = [
        'title',
        'due_date',
        'due_odometer_km',
        'completed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'due_odometer_km' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function getStatusAttribute(): string
    {
        if ($this->completed_at) {
            return 'completed';
        }

        $today = now()->startOfDay();
        $currentOdometer = $this->vehicle?->current_odometer_km;
        $odometerReached = $this->due_odometer_km !== null
            && $currentOdometer !== null
            && $currentOdometer >= $this->due_odometer_km;

        if (($this->due_date && $this->due_date->lt($today)) || $odometerReached) {
            return 'overdue';
        }

        if ($this->due_date && $this->due_date->isSameDay($today)) {
            return 'due_today';
        }

        $dateIsUpcoming = $this->due_date
            && $this->due_date->between($today, $today->copy()->addDays(self::UPCOMING_DAYS), true);
        $odometerIsUpcoming = $this->due_odometer_km !== null
            && $currentOdometer !== null
            && $this->due_odometer_km - $currentOdometer <= self::UPCOMING_KILOMETERS;

        return $dateIsUpcoming || $odometerIsUpcoming ? 'upcoming' : 'on_track';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'completed' => 'Concluído',
            'overdue' => 'Vencido',
            'due_today' => 'Vence hoje',
            'upcoming' => 'Próximo',
            default => 'Em dia',
        };
    }
}
