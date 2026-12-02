<?php

use App\Http\Controllers\Web\AdminOversightController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CurrencyController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\LocaleController;
use App\Http\Controllers\Web\ShipmentController;
use Illuminate\Support\Facades\Route;

// Public Locale Switcher for 7 World Languages
Route::get('/locale/{locale}', [LocaleController::class, 'switch'])->name('locale.switch');

// Real-Time Market, Weather, Rates & News Telemetry API for Running Ticker
Route::get('/api/market-telemetry', [DashboardController::class, 'marketTelemetry'])->name('market.telemetry');
Route::get('/api/currency/rates', [CurrencyController::class, 'rates'])->name('currency.rates');
Route::get('/api/currency/history', [CurrencyController::class, 'history'])->name('currency.history');
Route::get('/api/currency/convert', [CurrencyController::class, 'convert'])->name('currency.convert');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/shipments', [DashboardController::class, 'shipments'])->name('shipments.index');
    Route::get('/currency', [CurrencyController::class, 'index'])->name('currency.index');
    Route::get('/tracking', [DashboardController::class, 'tracking'])->name('tracking.index');
    Route::get('/tracking/{shipment}', [DashboardController::class, 'trackingShow'])->name('tracking.show');
    Route::get('/tracking/{shipment}/data', [DashboardController::class, 'trackingData'])->name('tracking.data');
    Route::get('/exceptions', [DashboardController::class, 'exceptions'])->name('exceptions.index');
    Route::get('/carriers', [DashboardController::class, 'carriers'])->name('carriers.index');

    // Admin & Operator operational routes (create & update shipments + reports)
    Route::middleware('role:admin,operator')->group(function () {
        Route::get('/reports', [DashboardController::class, 'reports'])->name('reports.index');
        Route::get('/shipments/create', [ShipmentController::class, 'create'])->name('shipments.create');
        Route::post('/shipments', [ShipmentController::class, 'store'])->name('shipments.store');
        Route::get('/shipments/{shipment}/edit', [ShipmentController::class, 'edit'])->name('shipments.edit');
        Route::put('/shipments/{shipment}', [ShipmentController::class, 'update'])->name('shipments.update');
    });

    // Admin-only routes (delete shipments + operator oversight & user management)
    Route::middleware('role:admin')->group(function () {
        Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])->name('shipments.destroy');
        Route::get('/admin/oversight', [AdminOversightController::class, 'index'])->name('admin.oversight');
        Route::patch('/admin/users/{user}/toggle', [AdminOversightController::class, 'toggleUserStatus'])->name('admin.users.toggle');
    });
});
