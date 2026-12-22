<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\VehicleMake;
use App\Models\VehicleModel;
use App\Models\VehicleType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class VehicleController extends Controller
{
    public function index(Request $request): View
    {
        $vehicles = $request->user()->vehicles()->latest()->get();

        return view('vehicles.index', compact('vehicles'));
    }

    public function makes(VehicleType $vehicleType): JsonResponse
    {
        return response()->json($vehicleType->makes()->orderBy('name')->get(['id', 'name']));
    }

    public function photo(Request $request, Vehicle $vehicle): StreamedResponse
    {
        $vehicle = $request->user()->vehicles()->findOrFail($vehicle->getKey());
        abort_unless($vehicle->photo_path, 404);

        $disk = Storage::disk('azure_images');
        abort_unless($disk->exists($vehicle->photo_path), 404);

        return $disk->response(
            $vehicle->photo_path,
            null,
            ['Cache-Control' => 'private, max-age=300'],
            'inline',
        );
    }

    public function models(VehicleMake $vehicleMake): JsonResponse
    {
        return response()->json($vehicleMake->models()->orderBy('name')->get(['id', 'name']));
    }

    public function create(Request $request): View
    {
        $catalog = $this->catalogFormData($request);

        return view('vehicles.create', $catalog);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->vehicleRules($request));
        $photo = $validated['photo'] ?? null;
        unset($validated['photo'], $validated['remove_photo']);

        $storedPath = null;
        try {
            $vehicle = DB::transaction(function () use ($request, $validated, $photo, &$storedPath) {
                $vehicle = $request->user()->vehicles()->create($this->vehicleAttributes($validated));

                if ($photo) {
                    $storedPath = $photo->store("users/{$request->user()->id}/vehicles/{$vehicle->id}", 'azure_images');
                    if (! $storedPath) {
                        throw new RuntimeException('Não foi possível enviar a foto do veículo para o armazenamento.');
                    }

                    $vehicle->forceFill(['photo_path' => $storedPath])->save();
                }

                return $vehicle;
            });
        } catch (Throwable $exception) {
            if ($storedPath) {
                Storage::disk('azure_images')->delete($storedPath);
            }

            throw $exception;
        }

        return redirect()
            ->route('vehicles.edit', $vehicle)
            ->with('status', 'Veículo cadastrado com sucesso.');
    }

    public function edit(Request $request, Vehicle $vehicle): View
    {
        $vehicle = $request->user()->vehicles()->with('vehicleModel.make.type')->findOrFail($vehicle->id);

        $matchedModel = $vehicle->vehicleModel;
        $matchedMake = $matchedModel?->make;

        if (! $matchedMake) {
            $matchedModel = VehicleModel::query()
                ->with('make.type')
                ->where('name', $vehicle->model)
                ->whereHas('make', fn ($query) => $query->where('name', $vehicle->make))
                ->first();
            $matchedMake = $matchedModel?->make;
        }

        $defaults = [
            'vehicle_type_id' => $matchedMake?->vehicle_type_id ?? $vehicle->vehicle_type_id,
            'vehicle_make_id' => $matchedMake?->id ?? 'other',
            'vehicle_model_id' => $matchedModel?->id ?? 'other',
            'custom_make' => $matchedMake ? '' : $vehicle->make,
            'custom_model' => $matchedModel ? '' : $vehicle->model,
        ];
        $catalog = $this->catalogFormData($request, $defaults);

        return view('vehicles.edit', ['vehicle' => $vehicle] + $catalog);
    }

    public function update(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $vehicle = $request->user()->vehicles()->findOrFail($vehicle->id);
        $validated = $request->validate($this->vehicleRules($request));
        $photo = $validated['photo'] ?? null;
        $removePhoto = (bool) ($validated['remove_photo'] ?? false);
        unset($validated['photo'], $validated['remove_photo']);

        $oldPhotoPath = $vehicle->photo_path;
        $newPhotoPath = null;

        if ($photo) {
            $newPhotoPath = $photo->store("users/{$request->user()->id}/vehicles/{$vehicle->id}", 'azure_images');
            if (! $newPhotoPath) {
                throw new RuntimeException('Não foi possível enviar a foto do veículo para o armazenamento.');
            }
        }

        try {
            DB::transaction(function () use ($vehicle, $validated, $newPhotoPath, $removePhoto) {
                $vehicle->update($this->vehicleAttributes($validated));

                if ($newPhotoPath) {
                    $vehicle->forceFill(['photo_path' => $newPhotoPath])->save();
                } elseif ($removePhoto) {
                    $vehicle->forceFill(['photo_path' => null])->save();
                }
            });
        } catch (Throwable $exception) {
            if ($newPhotoPath) {
                Storage::disk('azure_images')->delete($newPhotoPath);
            }

            throw $exception;
        }

        if ($oldPhotoPath && ($newPhotoPath || $removePhoto)) {
            Storage::disk('azure_images')->delete($oldPhotoPath);
        }

        return redirect()
            ->route('vehicles.edit', $vehicle)
            ->with('status', 'Dados do veículo atualizados com sucesso.');
    }

    /** @return array<string, mixed> */
    private function vehicleRules(Request $request): array
    {
        $makeIsCustom = $request->input('vehicle_make_id') === 'other';
        $modelIsCustom = $request->input('vehicle_model_id') === 'other';
        $typeId = filter_var($request->input('vehicle_type_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $makeId = filter_var($request->input('vehicle_make_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

        $makeRules = ['required', 'string'];
        if ($makeIsCustom) {
            $makeRules[] = Rule::in(['other']);
        } else {
            $makeRules[] = 'integer';
            $makeRules[] = Rule::exists('vehicle_makes', 'id')
                ->where('vehicle_type_id', $typeId);
        }

        $modelRules = ['required', 'string'];
        if ($modelIsCustom || $makeIsCustom) {
            $modelRules[] = Rule::in(['other']);
        } else {
            $modelRules[] = 'integer';
            $modelRules[] = Rule::exists('vehicle_models', 'id')
                ->where('vehicle_make_id', $makeId);
        }

        return [
            'vehicle_type_id' => [
                $makeIsCustom ? 'nullable' : 'required',
                'integer',
                Rule::exists('vehicle_types', 'id'),
            ],
            'vehicle_make_id' => $makeRules,
            'vehicle_model_id' => $modelRules,
            'custom_make' => ['required_if:vehicle_make_id,other', 'nullable', 'string', 'max:255'],
            'custom_model' => ['required_if:vehicle_model_id,other', 'nullable', 'string', 'max:255'],
            'nickname' => ['nullable', 'string', 'max:255'],
            'year' => ['nullable', 'integer', 'min:1886', 'max:'.(now()->year + 1)],
            'current_odometer_km' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_photo' => ['nullable', 'boolean'],
        ];
    }

    /** @param array<string, mixed> $validated
     *  @return array<string, mixed>
     */
    private function vehicleAttributes(array $validated): array
    {
        $make = null;
        $model = null;
        $vehicleModel = null;

        if ($validated['vehicle_make_id'] === 'other') {
            $make = trim($validated['custom_make']);
            $model = trim($validated['custom_model']);
        } else {
            $selectedMake = VehicleMake::query()->findOrFail($validated['vehicle_make_id']);
            $make = $selectedMake->name;

            if ($validated['vehicle_model_id'] === 'other') {
                $model = trim($validated['custom_model']);
            } else {
                $vehicleModel = $selectedMake->models()->findOrFail($validated['vehicle_model_id']);
                $model = $vehicleModel->name;
            }
        }

        return [
            'nickname' => $validated['nickname'] ?? null,
            'make' => $make,
            'model' => $model,
            'vehicle_type_id' => $validated['vehicle_type_id'] ?? null,
            'vehicle_model_id' => $vehicleModel?->id,
            'year' => $validated['year'] ?? null,
            'current_odometer_km' => $validated['current_odometer_km'] ?? null,
        ];
    }

    /** @param array<string, mixed> $defaults
     *  @return array<string, mixed>
     */
    private function catalogFormData(Request $request, array $defaults = []): array
    {
        $vehicleTypes = VehicleType::query()->orderBy('name')->get(['id', 'name']);
        $selectedTypeId = $request->old('vehicle_type_id', $defaults['vehicle_type_id'] ?? '');
        $selectedMakeId = $request->old('vehicle_make_id', $defaults['vehicle_make_id'] ?? '');
        $selectedModelId = $request->old('vehicle_model_id', $defaults['vehicle_model_id'] ?? '');
        $customMake = $request->old('custom_make', $defaults['custom_make'] ?? '');
        $customModel = $request->old('custom_model', $defaults['custom_model'] ?? '');

        $selectedTypeId = filter_var($selectedTypeId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

        if ($selectedMakeId !== 'other') {
            $selectedMakeId = filter_var($selectedMakeId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: '';
        }

        $vehicleMakes = $selectedTypeId
            ? VehicleMake::query()
                ->where('vehicle_type_id', $selectedTypeId)
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();

        $selectedMake = $selectedMakeId !== 'other'
            ? $vehicleMakes->firstWhere('id', (int) $selectedMakeId)
            : null;

        $vehicleModels = $selectedMake
            ? $selectedMake->models()->orderBy('name')->get(['id', 'name'])
            : collect();

        return compact(
            'vehicleTypes',
            'vehicleMakes',
            'vehicleModels',
            'selectedTypeId',
            'selectedMakeId',
            'selectedModelId',
            'customMake',
            'customModel',
        );
    }
}
