<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\VehicleExpense;
use App\Services\FuelConsumptionCalculator;
use Illuminate\Support\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class VehicleExpenseController extends Controller
{
    public function indexAll(Request $request): View
    {
        $categories = [
            'fuel' => 'Abastecimento',
            'oil_change' => 'Troca de óleo',
            'maintenance' => 'Manutenção',
            'repair' => 'Reparo',
            'tires' => 'Pneus',
            'insurance' => 'Seguro',
            'taxes' => 'Impostos e documentação',
            'other' => 'Outro',
        ];

        $filters = $request->validate([
            'vehicle' => ['nullable', 'integer'],
            'category' => ['nullable', Rule::in(array_keys($categories))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $vehicles = $request->user()->vehicles()
            ->orderBy('nickname')
            ->orderBy('make')
            ->orderBy('model')
            ->get();

        $expensesQuery = VehicleExpense::query()
            ->whereHas('vehicle', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with(['vehicle', 'attachments']);

        if (! empty($filters['vehicle'])) {
            $selectedVehicle = $request->user()->vehicles()->findOrFail($filters['vehicle']);
            $expensesQuery->where('vehicle_id', $selectedVehicle->id);
        }

        if (! empty($filters['category'])) {
            $expensesQuery->where('category', $filters['category']);
        }

        if (! empty($filters['from'])) {
            $expensesQuery->whereDate('occurred_at', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $expensesQuery->whereDate('occurred_at', '<=', $filters['to']);
        }

        $totalAmount = (clone $expensesQuery)->sum('amount');
        $totalCount = (clone $expensesQuery)->count();

        $chartStart = ! empty($filters['from'])
            ? Carbon::parse($filters['from'])->startOfMonth()
            : (! empty($filters['to'])
                ? Carbon::parse($filters['to'])->startOfMonth()->subMonths(5)
                : now()->startOfMonth()->subMonths(5));
        $chartEnd = ! empty($filters['to'])
            ? Carbon::parse($filters['to'])->endOfMonth()
            : now()->endOfMonth();

        if ($chartStart->greaterThan($chartEnd)) {
            $chartEnd = $chartStart->copy()->endOfMonth();
        }

        $chartQuery = clone $expensesQuery;
        $chartQuery->whereDate('occurred_at', '>=', $chartStart->toDateString())
            ->whereDate('occurred_at', '<=', $chartEnd->toDateString());

        $topExpenses = (clone $chartQuery)
            ->withoutEagerLoads()
            ->selectRaw("COALESCE(NULLIF(LOWER(TRIM(description)), ''), category) as label_key, SUM(amount) as total, COUNT(*) as occurrences")
            ->groupBy('label_key')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $chartTopExpenseLabels = $topExpenses->map(function ($expense) use ($categories) {
            $label = $categories[$expense->label_key] ?? Str::title($expense->label_key);

            return Str::limit($label, 32);
        })->all();
        $chartTopExpenseDetails = $topExpenses->map(fn ($expense) => (int) $expense->occurrences)->all();
        $chartTopExpenseValues = $topExpenses->map(fn ($expense) => (float) $expense->total)->all();

        $vehicleTotals = (clone $chartQuery)
            ->selectRaw('vehicle_id, SUM(amount) as total')
            ->groupBy('vehicle_id')
            ->pluck('total', 'vehicle_id');

        $chartVehicleData = $vehicleTotals
            ->map(function ($total, $vehicleId) use ($vehicles) {
                $vehicle = $vehicles->firstWhere('id', (int) $vehicleId);

                return [
                    'label' => $vehicle?->nickname ?: trim(($vehicle?->make ?? '').' '.($vehicle?->model ?? '')),
                    'total' => (float) $total,
                ];
            })
            ->sortByDesc('total')
            ->values();
        $chartVehicleLabels = $chartVehicleData->pluck('label')->all();
        $chartVehicleValues = $chartVehicleData->pluck('total')->all();

        $chartPeriodLabel = ! empty($filters['from']) || ! empty($filters['to'])
            ? 'Período selecionado'
            : 'Últimos 6 meses';

        $expenses = $expensesQuery
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('expenses.index', compact(
            'categories',
            'chartPeriodLabel',
            'chartTopExpenseDetails',
            'chartTopExpenseLabels',
            'chartTopExpenseValues',
            'chartVehicleLabels',
            'chartVehicleValues',
            'expenses',
            'filters',
            'totalAmount',
            'totalCount',
            'vehicles',
        ));
    }

    public function index(Request $request, Vehicle $vehicle, FuelConsumptionCalculator $fuelCalculator): View
    {
        $vehicle = $this->findOwnedVehicle($request, $vehicle);
        $expenses = $vehicle->expenses()->with('attachments')->latest('occurred_at')->get();
        $fuelExpenses = $vehicle->expenses()
            ->where('category', 'fuel')
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get();
        $fuelConsumption = $fuelCalculator->calculate($fuelExpenses);

        return view('vehicles.expenses.index', compact('vehicle', 'expenses', 'fuelConsumption'));
    }

    public function create(Request $request, Vehicle $vehicle): View
    {
        $vehicle = $this->findOwnedVehicle($request, $vehicle);

        return view('vehicles.expenses.create', compact('vehicle'));
    }

    public function createAll(Request $request): View
    {
        $vehicles = $request->user()->vehicles()
            ->orderBy('nickname')
            ->orderBy('make')
            ->orderBy('model')
            ->get();

        return view('expenses.create', compact('vehicles'));
    }

    public function store(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $vehicle = $this->findOwnedVehicle($request, $vehicle);
        $validated = $this->normalizeFuelFields($request->validate($this->expenseRules()));
        $this->createExpense($vehicle, $validated);

        return redirect()
            ->route('vehicles.expenses.index', $vehicle)
            ->with('status', 'Despesa registrada com sucesso.');
    }

    public function storeAll(Request $request): RedirectResponse
    {
        $validated = $this->normalizeFuelFields($request->validate([
            'vehicle_id' => ['required', 'integer'],
        ] + $this->expenseRules()));

        $vehicle = $request->user()->vehicles()->findOrFail($validated['vehicle_id']);
        unset($validated['vehicle_id']);

        $this->createExpense($vehicle, $validated);

        return redirect()
            ->route('expenses.index', ['vehicle' => $vehicle->id])
            ->with('status', 'Despesa registrada com sucesso.');
    }

    public function destroyAll(Request $request, int $expense): RedirectResponse
    {
        $expense = VehicleExpense::query()
            ->whereKey($expense)
            ->whereHas('vehicle', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with('attachments')
            ->firstOrFail();

        $this->deleteExpenseAndAttachments($expense);

        return redirect()
            ->route('expenses.index', $request->only(['vehicle', 'category', 'from', 'to']))
            ->with('status', 'Despesa excluída com sucesso.');
    }

    public function edit(Request $request, Vehicle $vehicle, VehicleExpense $expense): View
    {
        $vehicle = $this->findOwnedVehicle($request, $vehicle);
        $expense = $vehicle->expenses()->findOrFail($expense->getKey());

        $expense->load('attachments');

        return view('vehicles.expenses.edit', compact('vehicle', 'expense'));
    }

    public function update(Request $request, Vehicle $vehicle, VehicleExpense $expense): RedirectResponse
    {
        $vehicle = $this->findOwnedVehicle($request, $vehicle);
        $expense = $vehicle->expenses()->findOrFail($expense->getKey());
        $validated = $this->normalizeFuelFields($request->validate($this->expenseRules(max(0, 5 - $expense->attachments()->count()))));
        $attachments = $validated['attachments'] ?? [];
        unset($validated['attachments']);

        $storedPaths = [];
        try {
            DB::transaction(function () use ($expense, $validated, $attachments, &$storedPaths) {
                $expense->update($validated);
                $this->storeAttachments($expense, $attachments, $storedPaths);
            });
        } catch (Throwable $exception) {
            Storage::disk('azure')->delete($storedPaths);
            throw $exception;
        }
        $expense->refresh();
        $vehicle->updateOdometerFromExpense($expense->odometer_km);

        return redirect()
            ->route('vehicles.expenses.index', $vehicle)
            ->with('status', 'Despesa atualizada com sucesso.');
    }

    public function destroy(Request $request, Vehicle $vehicle, VehicleExpense $expense): RedirectResponse
    {
        $vehicle = $this->findOwnedVehicle($request, $vehicle);
        $expense = $vehicle->expenses()->with('attachments')->findOrFail($expense->getKey());
        $this->deleteExpenseAndAttachments($expense);

        return redirect()
            ->route('vehicles.expenses.index', $vehicle)
            ->with('status', 'Despesa excluída com sucesso.');
    }

    private function findOwnedVehicle(Request $request, Vehicle $vehicle): Vehicle
    {
        return $request->user()->vehicles()->findOrFail($vehicle->getKey());
    }

    private function deleteExpenseAndAttachments(VehicleExpense $expense): void
    {
        foreach ($expense->attachments as $attachment) {
            Storage::disk($attachment->disk)->delete($attachment->path);
        }

        $expense->delete();
    }

    /** @param array<string, mixed> $validated */
    private function createExpense(Vehicle $vehicle, array $validated): VehicleExpense
    {
        $attachments = $validated['attachments'] ?? [];
        unset($validated['attachments']);

        $storedPaths = [];
        try {
            $expense = DB::transaction(function () use ($vehicle, $validated, $attachments, &$storedPaths) {
                $expense = $vehicle->expenses()->create($validated);
                $this->storeAttachments($expense, $attachments, $storedPaths);

                return $expense;
            });
        } catch (Throwable $exception) {
            Storage::disk('azure')->delete($storedPaths);
            throw $exception;
        }

        $vehicle->updateOdometerFromExpense($expense->odometer_km);

        return $expense;
    }

    /** @return array<string, array<int, mixed>> */
    private function expenseRules(int $availableAttachmentSlots = 5): array
    {
        return [
            'category' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'occurred_at' => ['required', 'date'],
            'odometer_km' => [
                Rule::requiredIf(fn () => request()->input('category') === 'fuel' && request()->boolean('is_full_tank')),
                'nullable', 'integer', 'min:0', 'max:4294967295',
            ],
            'liters' => [
                'exclude_unless:category,fuel',
                Rule::requiredIf(fn () => request()->input('category') === 'fuel' && request()->boolean('is_full_tank')),
                'nullable', 'numeric', 'decimal:0,3', 'gt:0', 'max:1000',
            ],
            'is_full_tank' => ['exclude_unless:category,fuel', 'nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
            'attachments' => ['nullable', 'array', 'max:'.$availableAttachmentSlots],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    /** @param array<string, mixed> $validated @return array<string, mixed> */
    private function normalizeFuelFields(array $validated): array
    {
        if (($validated['category'] ?? null) !== 'fuel') {
            $validated['liters'] = null;
            $validated['is_full_tank'] = false;

            return $validated;
        }

        $validated['is_full_tank'] = filter_var($validated['is_full_tank'] ?? false, FILTER_VALIDATE_BOOLEAN);

        return $validated;
    }

    /** @param array<int, \Illuminate\Http\UploadedFile> $files @param array<int, string> $storedPaths */
    private function storeAttachments(VehicleExpense $expense, array $files, array &$storedPaths): void
    {
        foreach ($files as $file) {
            $path = $file->store("users/{$expense->vehicle->user_id}/expenses/{$expense->getKey()}", 'azure');
            if (! $path) {
                throw new RuntimeException('Não foi possível enviar um dos anexos para o armazenamento.');
            }

            $storedPaths[] = $path;
            $originalName = basename(str_replace('\\', '/', $file->getClientOriginalName()));

            $expense->attachments()->create([
                'disk' => 'azure',
                'path' => $path,
                'original_name' => Str::limit($originalName, 255, ''),
                'mime_type' => $file->getMimeType() ?: null,
                'size' => $file->getSize(),
            ]);
        }
    }
}
