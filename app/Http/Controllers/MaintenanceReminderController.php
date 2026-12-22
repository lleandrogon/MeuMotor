<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceReminder;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaintenanceReminderController extends Controller
{
    public function overview(Request $request): View
    {
        $reminders = MaintenanceReminder::query()
            ->with('vehicle')
            ->whereHas('vehicle', fn ($query) => $query->where('user_id', $request->user()->id))
            ->orderBy('completed_at')
            ->orderBy('due_date')
            ->orderBy('due_odometer_km')
            ->get();

        return view('maintenance-reminders.index', compact('reminders'));
    }

    public function index(Request $request, Vehicle $vehicle): View
    {
        $vehicle = $this->findOwnedVehicle($request, $vehicle);
        $reminders = $vehicle->maintenanceReminders()
            ->orderBy('completed_at')
            ->orderBy('due_date')
            ->orderBy('due_odometer_km')
            ->get();

        return view('vehicles.maintenance-reminders.index', compact('vehicle', 'reminders'));
    }

    public function create(Request $request, Vehicle $vehicle): View
    {
        $vehicle = $this->findOwnedVehicle($request, $vehicle);

        return view('vehicles.maintenance-reminders.create', compact('vehicle'));
    }

    public function store(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $vehicle = $this->findOwnedVehicle($request, $vehicle);
        $vehicle->maintenanceReminders()->create($request->validate($this->reminderRules()));

        return redirect()
            ->route('vehicles.maintenance-reminders.index', $vehicle)
            ->with('status', 'Lembrete criado com sucesso.');
    }

    public function edit(Request $request, Vehicle $vehicle, MaintenanceReminder $reminder): View
    {
        $vehicle = $this->findOwnedVehicle($request, $vehicle);
        $reminder = $vehicle->maintenanceReminders()->findOrFail($reminder->getKey());

        return view('vehicles.maintenance-reminders.edit', compact('vehicle', 'reminder'));
    }

    public function update(Request $request, Vehicle $vehicle, MaintenanceReminder $reminder): RedirectResponse
    {
        $vehicle = $this->findOwnedVehicle($request, $vehicle);
        $reminder = $vehicle->maintenanceReminders()->findOrFail($reminder->getKey());
        $reminder->update($request->validate($this->reminderRules()));

        return redirect()
            ->route('vehicles.maintenance-reminders.index', $vehicle)
            ->with('status', 'Lembrete atualizado com sucesso.');
    }

    public function complete(Request $request, Vehicle $vehicle, MaintenanceReminder $reminder): RedirectResponse
    {
        $vehicle = $this->findOwnedVehicle($request, $vehicle);
        $vehicle->maintenanceReminders()
            ->findOrFail($reminder->getKey())
            ->update(['completed_at' => now()]);

        return redirect()
            ->route('vehicles.maintenance-reminders.index', $vehicle)
            ->with('status', 'Lembrete marcado como concluído.');
    }

    public function destroy(Request $request, Vehicle $vehicle, MaintenanceReminder $reminder): RedirectResponse
    {
        $vehicle = $this->findOwnedVehicle($request, $vehicle);
        $vehicle->maintenanceReminders()->findOrFail($reminder->getKey())->delete();

        return redirect()
            ->route('vehicles.maintenance-reminders.index', $vehicle)
            ->with('status', 'Lembrete excluído com sucesso.');
    }

    private function findOwnedVehicle(Request $request, Vehicle $vehicle): Vehicle
    {
        return $request->user()->vehicles()->findOrFail($vehicle->getKey());
    }

    /** @return array<string, array<int, int|string>> */
    private function reminderRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'due_date' => ['nullable', 'required_without:due_odometer_km', 'date'],
            'due_odometer_km' => ['nullable', 'required_without:due_date', 'integer', 'min:0', 'max:4294967295'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
