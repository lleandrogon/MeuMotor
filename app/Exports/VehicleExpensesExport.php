<?php

namespace App\Exports;

use App\Models\VehicleExpense;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class VehicleExpensesExport implements FromQuery, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithMapping
{
    public function __construct(
        private readonly int $userId,
        private readonly ?int $vehicleId = null,
    ) {}

    public function query(): Builder
    {
        return VehicleExpense::query()
            ->with('vehicle')
            ->whereHas('vehicle', fn (Builder $query) => $query->where('user_id', $this->userId))
            ->when($this->vehicleId, fn (Builder $query) => $query->where('vehicle_id', $this->vehicleId))
            ->orderBy('occurred_at')
            ->orderBy('vehicle_id')
            ->orderBy('id');
    }

    public function headings(): array
    {
        return [
            'Data',
            'Veículo',
            'Categoria',
            'Descrição',
            'Valor (R$)',
            'Quilometragem (km)',
            'Observações',
        ];
    }

    public function map($expense): array
    {
        return [
            $expense->occurred_at?->format('d/m/Y'),
            $this->safeText($expense->vehicle->nickname ?: $expense->vehicle->make.' '.$expense->vehicle->model),
            $this->categoryLabel($expense->category),
            $this->safeText($expense->description),
            (float) $expense->amount,
            $expense->odometer_km,
            $this->safeText($expense->notes),
        ];
    }

    public function columnFormats(): array
    {
        return [
            'E' => NumberFormat::FORMAT_NUMBER_00,
        ];
    }

    private function categoryLabel(string $category): string
    {
        return match ($category) {
            'fuel' => 'Abastecimento',
            'oil_change' => 'Troca de óleo',
            'maintenance' => 'Manutenção',
            'repair' => 'Reparo',
            'tires' => 'Pneus',
            'insurance' => 'Seguro',
            'taxes' => 'Impostos e documentação',
            default => 'Outro',
        };
    }

    private function safeText(?string $value): ?string
    {
        if ($value !== null && preg_match('/^[=+\-@]/u', $value)) {
            return "'".$value;
        }

        return $value;
    }
}
