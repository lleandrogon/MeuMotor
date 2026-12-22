<?php

namespace App\Http\Controllers;

use App\Exports\VehicleExpensesExport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VehicleExpenseExportController extends Controller
{
    public function __invoke(Request $request): BinaryFileResponse
    {
        $validated = $request->validate([
            'vehicle' => ['nullable', 'integer', 'min:1'],
        ]);

        $user = $request->user();
        $vehicleId = isset($validated['vehicle']) ? (int) $validated['vehicle'] : null;

        if ($vehicleId !== null) {
            $user->vehicles()->findOrFail($vehicleId);
        }

        $filename = 'meumotor-despesas-'.now()->format('Y-m-d').'.xlsx';

        return Excel::download(
            new VehicleExpensesExport((int) $user->id, $vehicleId),
            $filename,
        );
    }
}
