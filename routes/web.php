<?php

use App\Http\Controllers\Web\AdminOversightController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CurrencyController;
use App\Http\Controllers\Web\CustomerPortalController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\LocaleController;
use App\Http\Controllers\Web\OrderScreeningController;
use App\Http\Controllers\Web\ShipmentController;
use App\Http\Controllers\Web\TimelineController;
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
    Route::post('/register/customer', [AuthController::class, 'registerCustomer'])->name('register.customer');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/shipments', [DashboardController::class, 'shipments'])->name('shipments.index');
    Route::get('/currency', [CurrencyController::class, 'index'])->name('currency.index');
    Route::get('/tracking', [DashboardController::class, 'tracking'])->name('tracking.index');
    Route::get('/tracking/{shipment}', [DashboardController::class, 'trackingShow'])->name('tracking.show');
    Route::get('/tracking/{shipment}/data', [DashboardController::class, 'trackingData'])->name('tracking.data');
    Route::get('/timeline', [TimelineController::class, 'index'])->name('timeline.index');
    Route::get('/timeline/{shipment}', [TimelineController::class, 'index'])->name('timeline.show');
    Route::get('/timeline/{shipment}/events', [TimelineController::class, 'events'])->name('timeline.events');
    Route::get('/places/nearby', [\App\Http\Controllers\Web\NearbyPlacesController::class, 'index'])->name('places.nearby');
    Route::get('/exceptions', [DashboardController::class, 'exceptions'])->name('exceptions.index');
    Route::get('/carriers', [DashboardController::class, 'carriers'])->name('carriers.index');

    // Customer-dedicated portal, order creation, and profile routes
    Route::middleware('role:customer')->prefix('customer')->name('customer.')->group(function () {
        Route::get('/portal', [CustomerPortalController::class, 'portal'])->name('portal');
        Route::get('/map-data', [CustomerPortalController::class, 'mapData'])->name('map_data');
        Route::get('/orders', [CustomerPortalController::class, 'ordersIndex'])->name('orders.index');
        Route::get('/orders/create', [CustomerPortalController::class, 'ordersCreate'])->name('orders.create');
        Route::post('/orders', [CustomerPortalController::class, 'ordersStore'])->name('orders.store');
        Route::get('/orders/{order}/nota', [CustomerPortalController::class, 'orderNota'])->name('orders.nota');
        Route::post('/orders/{order}/pay', [CustomerPortalController::class, 'orderPay'])->name('orders.pay');
        Route::get('/profile', [CustomerPortalController::class, 'profile'])->name('profile');
        Route::put('/profile', [CustomerPortalController::class, 'profileUpdate'])->name('profile.update');
    });

    // Admin & Operator operational routes (create & update shipments, order screening + reports)
    Route::middleware('role:admin,operator')->group(function () {
        Route::get('/reports', [DashboardController::class, 'reports'])->name('reports.index');
        Route::get('/orders/screening', [OrderScreeningController::class, 'index'])->name('orders.screening.index');
        Route::post('/orders/screening/{order}/approve', [OrderScreeningController::class, 'approve'])->name('orders.screening.approve');
        Route::post('/orders/screening/{order}/reject', [OrderScreeningController::class, 'reject'])->name('orders.screening.reject');
        Route::get('/shipments/create', [ShipmentController::class, 'create'])->name('shipments.create');
        Route::post('/shipments', [ShipmentController::class, 'store'])->name('shipments.store');
        Route::get('/shipments/{shipment}/edit', [ShipmentController::class, 'edit'])->name('shipments.edit');
        Route::put('/shipments/{shipment}', [ShipmentController::class, 'update'])->name('shipments.update');
        Route::post('/timeline/{shipment}/events', [TimelineController::class, 'storeEvent'])->name('timeline.events.store');
    });

    // Admin-only routes (delete shipments + operator oversight & user management)
    Route::middleware('role:admin')->group(function () {
        Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])->name('shipments.destroy');
        Route::get('/admin/oversight', [AdminOversightController::class, 'index'])->name('admin.oversight');
        Route::get('/admin/oversight/feed', [AdminOversightController::class, 'feed'])->name('admin.oversight.feed');
        Route::patch('/admin/users/{user}/toggle', [AdminOversightController::class, 'toggleUserStatus'])->name('admin.users.toggle');
    });
});
