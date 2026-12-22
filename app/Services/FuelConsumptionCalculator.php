<?php

namespace App\Services;

use App\Models\VehicleExpense;
use Illuminate\Database\Eloquent\Collection;

class FuelConsumptionCalculator
{
    /**
     * Calculates full-tank intervals from the fuel expenses in chronological order.
     * Liters between the starting and ending full-tank fills are included; the
     * starting fill is excluded because it establishes the interval baseline.
     *
     * @param Collection<int, VehicleExpense> $fuelExpenses
     * @return array{intervals: array<int, array<string, mixed>>, average: ?float, last_interval: ?array<string, mixed>, chart_labels: array<int, string>, chart_values: array<int, float>}
     */
    public function calculate(Collection $fuelExpenses): array
    {
        $fuelExpenses = $fuelExpenses->values();
        $intervals = [];
        $previousFullIndex = null;

        foreach ($fuelExpenses as $index => $expense) {
            if (! $expense->is_full_tank
                || $expense->odometer_km === null
                || $expense->liters === null
                || (float) $expense->liters <= 0) {
                continue;
            }

            if ($previousFullIndex !== null) {
                /** @var VehicleExpense $start */
                $start = $fuelExpenses->get($previousFullIndex);
                $distanceKm = $expense->odometer_km - $start->odometer_km;
                $intervalEntries = $fuelExpenses->slice($previousFullIndex + 1, $index - $previousFullIndex);
                $hasCompleteLiters = $intervalEntries->every(
                    fn (VehicleExpense $entry): bool => $entry->liters !== null && (float) $entry->liters > 0,
                );

                if ($distanceKm > 0 && $hasCompleteLiters) {
                    $liters = (float) $intervalEntries->sum(fn (VehicleExpense $entry): float => (float) $entry->liters);

                    if ($liters > 0) {
                        $intervals[] = [
                            'start_date' => $start->occurred_at,
                            'end_date' => $expense->occurred_at,
                            'start_odometer_km' => $start->odometer_km,
                            'end_odometer_km' => $expense->odometer_km,
                            'distance_km' => $distanceKm,
                            'liters' => $liters,
                            'consumption' => round($distanceKm / $liters, 2),
                        ];
                    }
                }
            }

            $previousFullIndex = $index;
        }

        $totalDistance = array_sum(array_column($intervals, 'distance_km'));
        $totalLiters = array_sum(array_column($intervals, 'liters'));
        $average = $totalLiters > 0 ? round($totalDistance / $totalLiters, 2) : null;

        return [
            'intervals' => $intervals,
            'average' => $average,
            'last_interval' => $intervals === [] ? null : $intervals[array_key_last($intervals)],
            'chart_labels' => array_map(
                fn (array $interval): string => $interval['start_date']->format('d/m/Y').' – '.$interval['end_date']->format('d/m/Y'),
                $intervals,
            ),
            'chart_values' => array_map(fn (array $interval): float => $interval['consumption'], $intervals),
        ];
    }
}
