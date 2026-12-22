<?php

namespace App\Http\Controllers;

use App\Models\VehicleExpense;
use App\Models\MaintenanceReminder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $vehiclesCount = $user->vehicles()->count();
        $vehicles = $user->vehicles()
            ->orderBy('make')
            ->orderBy('model')
            ->get(['id', 'nickname', 'make', 'model', 'year']);

        $requestedVehicleId = filter_var($request->query('vehicle'), FILTER_VALIDATE_INT);
        $selectedVehicle = $requestedVehicleId && $requestedVehicleId > 0
            ? $vehicles->firstWhere('id', $requestedVehicleId)
            : null;

        $monthlyExpenses = VehicleExpense::query()
            ->whereHas('vehicle', fn ($query) => $query->where('user_id', $user->id))
            ->when($selectedVehicle, fn ($query) => $query->where('vehicle_id', $selectedVehicle->id))
            ->whereBetween('occurred_at', [$monthStart, $monthEnd]);

        $monthlyExpensesTotal = (float) (clone $monthlyExpenses)->sum('amount');
        $monthlyExpensesCount = (clone $monthlyExpenses)->count();

        $chartStart = now()->startOfMonth()->subMonths(5);
        $chartEnd = now()->endOfMonth();
        $chartExpenses = VehicleExpense::query()
            ->whereHas('vehicle', fn ($query) => $query->where('user_id', $user->id))
            ->when($selectedVehicle, fn ($query) => $query->where('vehicle_id', $selectedVehicle->id))
            ->whereBetween('occurred_at', [$chartStart->toDateString(), $chartEnd->toDateString()])
            ->get(['amount', 'category', 'occurred_at']);

        $monthLabels = [];
        $monthTotals = [];
        for ($month = $chartStart->copy(); $month <= $chartEnd; $month->addMonth()) {
            $key = $month->format('Y-m');
            $monthLabels[] = $month->format('m/Y');
            $monthTotals[$key] = 0;
        }

        foreach ($chartExpenses as $expense) {
            $key = $expense->occurred_at->format('Y-m');
            $monthTotals[$key] = ($monthTotals[$key] ?? 0) + (float) $expense->amount;
        }

        $chartMonthlyLabels = $monthLabels;
        $chartMonthlyValues = array_values($monthTotals);
        $chartCategoryTotals = $chartExpenses
            ->groupBy('category')
            ->map(fn ($expenses) => $expenses->sum(fn (VehicleExpense $expense) => (float) $expense->amount))
            ->sortDesc();

        $chartCategoryLabels = $chartCategoryTotals->keys()->map(fn (string $category) => match ($category) {
            'fuel' => 'Abastecimento',
            'oil_change' => 'Troca de óleo',
            'maintenance' => 'Manutenção',
            'repair' => 'Reparo',
            'tires' => 'Pneus',
            'insurance' => 'Seguro',
            'taxes' => 'Impostos e documentação',
            default => 'Outro',
        })->all();
        $chartCategoryValues = $chartCategoryTotals->values()->all();

        $recentExpenses = VehicleExpense::query()
            ->with('vehicle')
            ->whereHas('vehicle', fn ($query) => $query->where('user_id', $user->id))
            ->when($selectedVehicle, fn ($query) => $query->where('vehicle_id', $selectedVehicle->id))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $maintenanceReminders = MaintenanceReminder::query()
            ->with('vehicle')
            ->whereNull('completed_at')
            ->whereHas('vehicle', fn ($query) => $query->where('user_id', $user->id))
            ->get()
            ->sortBy(fn (MaintenanceReminder $reminder) => [
                match ($reminder->status) {
                    'overdue' => 0,
                    'due_today' => 1,
                    'upcoming' => 2,
                    default => 3,
                },
                $reminder->due_date?->timestamp ?? PHP_INT_MAX,
                $reminder->due_odometer_km ?? PHP_INT_MAX,
            ])
            ->take(5);

        return view('dashboard', compact(
            'vehiclesCount',
            'vehicles',
            'selectedVehicle',
            'monthlyExpensesTotal',
            'monthlyExpensesCount',
            'chartMonthlyLabels',
            'chartMonthlyValues',
            'chartCategoryLabels',
            'chartCategoryValues',
            'recentExpenses',
            'maintenanceReminders',
        ));
    }
}
