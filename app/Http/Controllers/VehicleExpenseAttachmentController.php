<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\VehicleExpenseAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VehicleExpenseAttachmentController extends Controller
{
    public function download(Request $request, Vehicle $vehicle, int $expense, int $attachment): StreamedResponse
    {
        $ownedVehicle = $request->user()->vehicles()->findOrFail($vehicle->getKey());
        $ownedExpense = $ownedVehicle->expenses()->findOrFail($expense);
        $file = $ownedExpense->attachments()->findOrFail($attachment);

        return Storage::disk($file->disk)->download($file->path, $file->original_name);
    }

    public function destroy(Request $request, Vehicle $vehicle, int $expense, int $attachment): RedirectResponse
    {
        $ownedVehicle = $request->user()->vehicles()->findOrFail($vehicle->getKey());
        $ownedExpense = $ownedVehicle->expenses()->findOrFail($expense);
        $file = $ownedExpense->attachments()->findOrFail($attachment);

        Storage::disk($file->disk)->delete($file->path);
        $file->delete();

        return redirect()
            ->route('vehicles.expenses.edit', ['vehicle' => $ownedVehicle, 'expense' => $ownedExpense])
            ->with('status', 'Anexo removido com sucesso.');
    }
}
