<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AiAutomationController;
use App\Http\Controllers\BookingPortalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\SuperAdminController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - SalonFlow AI CRM SaaS Frontend
|--------------------------------------------------------------------------
*/

// Dashboard
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/dashboard', [DashboardController::class, 'index']);

// POS Terminal
Route::prefix('pos')->name('pos.')->group(function () {
    Route::get('/', [PosController::class, 'index'])->name('index');
});

// Operations Module
Route::prefix('operations')->name('operations.')->group(function () {
    Route::get('/calendar', [OperationsController::class, 'calendar'])->name('calendar');
    Route::get('/appointments', [OperationsController::class, 'appointments'])->name('appointments');
    Route::get('/customers', [OperationsController::class, 'customers'])->name('customers');
    Route::get('/services', [OperationsController::class, 'services'])->name('services');
    Route::get('/staff', [OperationsController::class, 'staff'])->name('staff');
    Route::get('/branches', [OperationsController::class, 'branches'])->name('branches');
    Route::get('/rooms-resources', [OperationsController::class, 'roomsResources'])->name('rooms-resources');
    Route::get('/waitlist', [OperationsController::class, 'waitlist'])->name('waitlist');
});

// Finance Module
Route::prefix('finance')->name('finance.')->group(function () {
    Route::get('/overview', [FinanceController::class, 'overview'])->name('overview');
    Route::get('/sales', [FinanceController::class, 'sales'])->name('sales');
    Route::get('/payroll', [FinanceController::class, 'payroll'])->name('payroll');
    Route::get('/expenses', [FinanceController::class, 'expenses'])->name('expenses');
    Route::get('/commissions', [FinanceController::class, 'commissions'])->name('commissions');
    Route::get('/refunds', [FinanceController::class, 'refunds'])->name('refunds');
});

// Inventory Module
Route::prefix('inventory')->name('inventory.')->group(function () {
    Route::get('/products', [InventoryController::class, 'products'])->name('products');
    Route::get('/stock', [InventoryController::class, 'stock'])->name('stock');
    Route::get('/suppliers', [InventoryController::class, 'suppliers'])->name('suppliers');
    Route::get('/purchase-orders', [InventoryController::class, 'purchaseOrders'])->name('purchase-orders');
    Route::get('/stock-transfers', [InventoryController::class, 'stockTransfers'])->name('stock-transfers');
});

// AI Automation Module
Route::prefix('ai')->name('ai.')->group(function () {
    Route::get('/command-center', [AiAutomationController::class, 'commandCenter'])->name('command-center');
    Route::get('/receptionist', [AiAutomationController::class, 'receptionist'])->name('receptionist');
    Route::get('/call-agent', [AiAutomationController::class, 'callAgent'])->name('call-agent');
    Route::get('/chat-agent', [AiAutomationController::class, 'chatAgent'])->name('chat-agent');
    Route::get('/conversations', [AiAutomationController::class, 'conversations'])->name('conversations');
    Route::get('/workflows', [AiAutomationController::class, 'workflows'])->name('workflows');
});

// Marketing Module
Route::prefix('marketing')->name('marketing.')->group(function () {
    Route::get('/offers', [MarketingController::class, 'offers'])->name('offers');
    Route::get('/loyalty', [MarketingController::class, 'loyalty'])->name('loyalty');
    Route::get('/memberships', [MarketingController::class, 'memberships'])->name('memberships');
    Route::get('/campaigns', [MarketingController::class, 'campaigns'])->name('campaigns');
    Route::get('/reviews', [MarketingController::class, 'reviews'])->name('reviews');
});

// Reports Module
Route::prefix('reports')->name('reports.')->group(function () {
    Route::get('/business', [ReportsController::class, 'business'])->name('business');
    Route::get('/ai', [ReportsController::class, 'ai'])->name('ai');
    Route::get('/export', [ReportsController::class, 'export'])->name('export');
});

// Administration Module
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::get('/roles', [AdminController::class, 'roles'])->name('roles');
    Route::get('/activity-log', [AdminController::class, 'activityLog'])->name('activity-log');
    Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
});

// Platform Super Admin
Route::prefix('super-admin')->name('super-admin.')->group(function () {
    Route::get('/tenants', [SuperAdminController::class, 'tenants'])->name('tenants');
});

// Customer Public Booking Portal
Route::get('/booking', [BookingPortalController::class, 'index'])->name('booking.index');

// Authentication Helper Routes
Route::get('/login', fn() => redirect('/'))->name('login');
Route::post('/logout', fn() => redirect('/'))->name('logout');
