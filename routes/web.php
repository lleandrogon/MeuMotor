<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MaintenanceReminderController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\VehicleExpenseExportController;
use App\Http\Controllers\VehicleExpenseController;
use App\Http\Controllers\VehicleExpenseAttachmentController;
use App\Http\Controllers\VehicleOdometerReadingController;
use App\Http\Controllers\ProfileAvatarController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');
    Route::get('profile/avatar', ProfileAvatarController::class)->name('profile.avatar');

    Route::get('reports/expenses/export', VehicleExpenseExportController::class)
        ->name('reports.expenses.export');
    Route::get('expenses/create', [VehicleExpenseController::class, 'createAll'])->name('expenses.create');
    Route::post('expenses', [VehicleExpenseController::class, 'storeAll'])->name('expenses.store');
    Route::get('expenses', [VehicleExpenseController::class, 'indexAll'])->name('expenses.index');
    Route::delete('expenses/{expense}', [VehicleExpenseController::class, 'destroyAll'])->name('expenses.destroy');

    Route::get('vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
    Route::get('vehicle-catalog/types/{vehicleType}/makes', [VehicleController::class, 'makes'])->name('vehicle-catalog.makes');
    Route::get('vehicle-catalog/makes/{vehicleMake}/models', [VehicleController::class, 'models'])->name('vehicle-catalog.models');
    Route::get('vehicles/create', [VehicleController::class, 'create'])->name('vehicles.create');
    Route::post('vehicles', [VehicleController::class, 'store'])->name('vehicles.store');
    Route::get('vehicles/{vehicle}/photo', [VehicleController::class, 'photo'])->name('vehicles.photo');
    Route::get('maintenance-reminders', [MaintenanceReminderController::class, 'overview'])->name('maintenance-reminders.index');

    Route::prefix('vehicles/{vehicle}')->name('vehicles.')->group(function () {
        Route::get('odometer', [VehicleOdometerReadingController::class, 'index'])->name('odometer.index');
        Route::post('odometer/readings', [VehicleOdometerReadingController::class, 'store'])->name('odometer.store');
        Route::get('odometer/readings/{reading}/edit', [VehicleOdometerReadingController::class, 'edit'])->name('odometer.edit');
        Route::put('odometer/readings/{reading}', [VehicleOdometerReadingController::class, 'update'])->name('odometer.update');
        Route::delete('odometer/readings/{reading}', [VehicleOdometerReadingController::class, 'destroy'])->name('odometer.destroy');
        Route::get('expenses', [VehicleExpenseController::class, 'index'])->name('expenses.index');
        Route::get('expenses/create', [VehicleExpenseController::class, 'create'])->name('expenses.create');
        Route::post('expenses', [VehicleExpenseController::class, 'store'])->name('expenses.store');
        Route::get('expenses/{expense}/edit', [VehicleExpenseController::class, 'edit'])->name('expenses.edit');
        Route::put('expenses/{expense}', [VehicleExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('expenses/{expense}', [VehicleExpenseController::class, 'destroy'])->name('expenses.destroy');
        Route::get('expenses/{expense}/attachments/{attachment}', [VehicleExpenseAttachmentController::class, 'download'])->name('expenses.attachments.download');
        Route::delete('expenses/{expense}/attachments/{attachment}', [VehicleExpenseAttachmentController::class, 'destroy'])->name('expenses.attachments.destroy');
    });

    Route::prefix('vehicles/{vehicle}/maintenance-reminders')->name('vehicles.maintenance-reminders.')->group(function () {
        Route::get('/', [MaintenanceReminderController::class, 'index'])->name('index');
        Route::get('create', [MaintenanceReminderController::class, 'create'])->name('create');
        Route::post('/', [MaintenanceReminderController::class, 'store'])->name('store');
        Route::get('{reminder}/edit', [MaintenanceReminderController::class, 'edit'])->name('edit');
        Route::put('{reminder}', [MaintenanceReminderController::class, 'update'])->name('update');
        Route::patch('{reminder}/complete', [MaintenanceReminderController::class, 'complete'])->name('complete');
        Route::delete('{reminder}', [MaintenanceReminderController::class, 'destroy'])->name('destroy');
    });

    Route::get('vehicles/{vehicle}/edit', [VehicleController::class, 'edit'])->name('vehicles.edit');
    Route::put('vehicles/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update');

    Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
    Volt::route('settings/password', 'settings.password')->name('settings.password');
    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');
});

require __DIR__.'/auth.php';
