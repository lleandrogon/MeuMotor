<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\VehicleOdometerReading;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class VehicleOdometerReadingController extends Controller
{
    public function index(Request $request, Vehicle $vehicle): View
    {
        $vehicle = $this->ownedVehicle($request, $vehicle);
        $categoryLabels = [
            'fuel' => 'Abastecimento',
            'oil_change' => 'Troca de óleo',
            'maintenance' => 'Manutenção',
            'repair' => 'Reparo',
            'tires' => 'Pneus',
            'insurance' => 'Seguro',
            'taxes' => 'Impostos e documentação',
            'other' => 'Outro',
        ];

        $entries = $vehicle->expenses()
            ->whereNotNull('odometer_km')
            ->get(['id', 'category', 'description', 'occurred_at', 'odometer_km', 'notes', 'created_at'])
            ->map(fn ($expense) => [
                'id' => $expense->id,
                'manual' => false,
                'odometer_km' => $expense->odometer_km,
                'recorded_at' => $expense->occurred_at,
                'created_at' => $expense->created_at,
                'title' => $expense->description ?: ($categoryLabels[$expense->category] ?? 'Despesa'),
                'notes' => $expense->notes,
            ])
            ->concat($vehicle->odometerReadings()->get()->map(fn (VehicleOdometerReading $reading) => [
                'id' => $reading->id,
                'manual' => true,
                'odometer_km' => $reading->odometer_km,
                'recorded_at' => $reading->recorded_at,
                'created_at' => $reading->created_at,
                'title' => 'Leitura manual',
                'notes' => $reading->notes,
                'reading' => $reading,
            ]))
            ->sort(function (array $left, array $right): int {
                $dateOrder = $left['recorded_at']->toDateString() <=> $right['recorded_at']->toDateString();
                if ($dateOrder !== 0) {
                    return $dateOrder;
                }

                $createdOrder = $left['created_at']->getTimestamp() <=> $right['created_at']->getTimestamp();

                return $createdOrder !== 0 ? $createdOrder : $left['id'] <=> $right['id'];
            })
            ->values();

        $previousOdometer = null;
        $history = $entries->map(function (array $entry) use (&$previousOdometer): array {
            $distance = $previousOdometer === null ? null : $entry['odometer_km'] - $previousOdometer;
            $entry['distance_km'] = $distance !== null && $distance >= 0 ? $distance : null;
            $entry['lower_than_previous'] = $distance !== null && $distance < 0;
            $previousOdometer = $entry['odometer_km'];

            return $entry;
        })->reverse()->values();

        $chartEntries = $history->reverse()->values();
        $chartLabels = $chartEntries->map(fn (array $entry) => $entry['recorded_at']->format('d/m/Y'))->all();
        $chartValues = $chartEntries->pluck('odometer_km')->all();

        return view('vehicles.odometer.index', compact('chartLabels', 'chartValues', 'history', 'vehicle'));
    }

    public function store(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $vehicle = $this->ownedVehicle($request, $vehicle);
        $validated = $request->validate($this->rules());

        $reading = $vehicle->odometerReadings()->create($validated);
        $this->updateCurrentOdometerIfLatest($vehicle, $reading->recorded_at, $reading->odometer_km);

        return redirect()->route('vehicles.odometer.index', $vehicle)->with('status', 'Leitura de quilometragem adicionada.');
    }

    public function edit(Request $request, Vehicle $vehicle, VehicleOdometerReading $reading): View
    {
        $vehicle = $this->ownedVehicle($request, $vehicle);
        $reading = $vehicle->odometerReadings()->findOrFail($reading->getKey());

        return view('vehicles.odometer.edit', compact('reading', 'vehicle'));
    }

    public function update(Request $request, Vehicle $vehicle, VehicleOdometerReading $reading): RedirectResponse
    {
        $vehicle = $this->ownedVehicle($request, $vehicle);
        $reading = $vehicle->odometerReadings()->findOrFail($reading->getKey());
        $reading->update($request->validate($this->rules()));
        $this->updateCurrentOdometerIfLatest($vehicle, $reading->recorded_at, $reading->odometer_km, $reading->getKey());

        return redirect()->route('vehicles.odometer.index', $vehicle)->with('status', 'Leitura de quilometragem atualizada.');
    }

    public function destroy(Request $request, Vehicle $vehicle, VehicleOdometerReading $reading): RedirectResponse
    {
        $vehicle = $this->ownedVehicle($request, $vehicle);
        $vehicle->odometerReadings()->findOrFail($reading->getKey())->delete();

        return redirect()->route('vehicles.odometer.index', $vehicle)->with('status', 'Leitura manual excluída.');
    }

    private function ownedVehicle(Request $request, Vehicle $vehicle): Vehicle
    {
        return $request->user()->vehicles()->findOrFail($vehicle->getKey());
    }

    /** @return array<string, array<int, string>> */
    private function rules(): array
    {
        return [
            'odometer_km' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'recorded_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    private function updateCurrentOdometerIfLatest(
        Vehicle $vehicle,
        Carbon $recordedAt,
        int $odometerKm,
        ?int $ignoreReadingId = null,
    ): void {
        $latestExpenseDate = $vehicle->expenses()
            ->whereNotNull('odometer_km')
            ->max('occurred_at');

        $manualReadings = $vehicle->odometerReadings()
            ->when($ignoreReadingId !== null, fn ($query) => $query->where('id', '<>', $ignoreReadingId));
        $latestManualDate = $manualReadings->max('recorded_at');

        $latestOtherDate = collect([$latestExpenseDate, $latestManualDate])
            ->filter()
            ->max();

        if ($latestOtherDate !== null && $recordedAt->toDateString() < $latestOtherDate) {
            return;
        }

        $vehicle->updateOdometerFromExpense($odometerKm);
    }
}
