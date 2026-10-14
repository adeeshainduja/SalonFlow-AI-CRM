<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AiAutomationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingPortalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\StatementController;
use App\Http\Controllers\SuperAdminController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - SalonFlow AI CRM SaaS Platform
|--------------------------------------------------------------------------
*/

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Secure Invitation & Password Setup
Route::get('/invitation/{token}', [AuthController::class, 'showSetPassword'])->name('invitation.accept');
Route::post('/invitation/{token}', [AuthController::class, 'setPassword'])->name('invitation.set-password');

// Fast Favicon Handler (Prevents blocking single-threaded development server)
Route::get('/favicon.ico', fn() => response()->noContent());

// Public Root Redirection
Route::get('/', function () {
    if (!auth()->check()) {
        return redirect()->route('login');
    }
    return redirect()->route('dashboard');
});

// Authenticated Application Workspace Routes
Route::middleware(['auth'])->group(function () {
    // Company Workspace Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/change-password', [AuthController::class, 'changePassword'])->name('change-password');

    // POS Terminal & Dynamic Checkout Workflow
    Route::prefix('pos')->name('pos.')->middleware(['permission:pos.view|pos.create'])->group(function () {
        Route::get('/', [PosController::class, 'index'])->name('index');
        Route::get('/customers/search', [PosController::class, 'searchCustomers'])->name('customers.search');
        Route::post('/customers/register', [PosController::class, 'registerCustomer'])->name('customers.register');
        Route::get('/customers/{customer}/history', [PosController::class, 'customerHistory'])->name('customers.history');
        Route::get('/services/{service}/configuration', [PosController::class, 'serviceConfiguration'])->name('services.configuration');
        Route::post('/calculate-price', [PosController::class, 'calculateServicePrice'])->name('calculate-price');
        Route::post('/checkout', [PosController::class, 'checkout'])->name('checkout');
        Route::get('/sales/{sale}/invoice', [PosController::class, 'invoice'])->name('invoice');
        Route::post('/register/close', [PosController::class, 'closeRegister'])->name('register.close');

        // Multi-Customer Operational Sessions
        Route::get('/sessions', [PosController::class, 'getActiveSessions'])->name('sessions.active');
        Route::get('/sessions/list', [PosController::class, 'getActiveSessions'])->name('sessions.list');
        Route::post('/sessions/auto-save', [PosController::class, 'autoSaveSession'])->name('sessions.autosave');
        Route::post('/sessions/autosave', [PosController::class, 'autoSaveSession'])->name('sessions.auto-save');
        Route::get('/sessions/{session}', [PosController::class, 'loadSession'])->name('sessions.load');
        Route::post('/sessions/{session}/confirm', [PosController::class, 'confirmSession'])->name('sessions.confirm');
        Route::post('/sessions/{session}/items', [PosController::class, 'addSessionItem'])->name('sessions.items.add');
        Route::delete('/sessions/{session}/items/{item}', [PosController::class, 'removeSessionItem'])->name('sessions.items.remove');
        Route::delete('/sessions/{session}', [PosController::class, 'cancelSession'])->name('sessions.destroy');
        Route::post('/sessions/{session}/cancel', [PosController::class, 'cancelSession'])->name('sessions.cancel');
        Route::post('/sessions/{session}/pay', [PosController::class, 'completeFinalPayment'])->name('sessions.pay');

        // Parked Tickets Management
        Route::get('/parked-tickets', [PosController::class, 'getParkedTickets'])->name('parked.list');
        Route::post('/park-ticket', [PosController::class, 'parkTicket'])->name('park');
        Route::post('/parked-tickets/{sale}/resume', [PosController::class, 'resumeParkedTicket'])->name('parked.resume');
        Route::delete('/parked-tickets/{sale}', [PosController::class, 'cancelParkedTicket'])->name('parked.cancel');
    });

    // Staff & Stylist Work Tasks
    Route::prefix('staff')->name('staff.')->group(function () {
        Route::get('/tasks', [\App\Http\Controllers\StaffTaskController::class, 'index'])->name('tasks.index');
        Route::post('/tasks/{task}/start', [\App\Http\Controllers\StaffTaskController::class, 'startTask'])->name('tasks.start');
        Route::post('/tasks/{task}/complete', [\App\Http\Controllers\StaffTaskController::class, 'completeTask'])->name('tasks.complete');
    });

    // Rental Products & Return Tracking
    Route::prefix('rentals')->name('rentals.')->group(function () {
        Route::get('/', [\App\Http\Controllers\RentalController::class, 'index'])->name('index');
        Route::post('/verify-identity', [\App\Http\Controllers\RentalController::class, 'verifyIdentity'])->name('verify-identity');
        Route::post('/{transaction}/handover', [\App\Http\Controllers\RentalController::class, 'handover'])->name('handover');
        Route::post('/{transaction}/return', [\App\Http\Controllers\RentalController::class, 'processReturn'])->name('return');
    });

// Operations Module & Company Admin Catalog Management
Route::prefix('operations')->name('operations.')->group(function () {
    Route::get('/calendar', [OperationsController::class, 'calendar'])->name('calendar')->middleware('permission:calendar.view');
    Route::get('/appointments', [OperationsController::class, 'appointments'])->name('appointments')->middleware('permission:appointments.view');
    Route::get('/customers', [OperationsController::class, 'customers'])->name('customers')->middleware('permission:customers.view');
    Route::get('/customers/search', [OperationsController::class, 'searchCustomers'])->name('customers.search')->middleware('permission:customers.view');
    Route::post('/customers', [OperationsController::class, 'storeCustomer'])->name('customers.store')->middleware('permission:customers.create');
    
    // Services & Methods
    Route::get('/services', [OperationsController::class, 'services'])->name('services')->middleware('permission:services.view');
    Route::post('/services', [OperationsController::class, 'storeService'])->name('services.store')->middleware('permission:services.create');
    Route::put('/services/{service}', [OperationsController::class, 'updateService'])->name('services.update')->middleware('permission:services.edit');
    Route::patch('/services/{service}/toggle-status', [OperationsController::class, 'toggleServiceStatus'])->name('services.toggle-status')->middleware('permission:services.edit');
    Route::post('/services/categories', [OperationsController::class, 'storeServiceCategory'])->name('services.categories.store')->middleware('permission:services.create');
    Route::put('/services/categories/{category}', [OperationsController::class, 'updateServiceCategory'])->name('services.categories.update')->middleware('permission:services.edit');
    Route::patch('/services/categories/{category}/toggle-status', [OperationsController::class, 'toggleServiceCategoryStatus'])->name('services.categories.toggle-status')->middleware('permission:services.edit');
    Route::get('/services/{service}/manage', [OperationsController::class, 'serviceManage'])->name('services.manage')->middleware('permission:services.edit');
    Route::post('/services/{service}/methods', [OperationsController::class, 'storeServiceMethod'])->name('services.methods.store')->middleware('permission:services.edit');
    Route::delete('/services/methods/{method}', [OperationsController::class, 'deleteServiceMethod'])->name('services.methods.delete')->middleware('permission:services.delete');
    Route::post('/services/{service}/option-groups', [OperationsController::class, 'storeServiceOptionGroup'])->name('services.option-groups.store')->middleware('permission:services.edit');
    Route::post('/services/option-groups/{group}/values', [OperationsController::class, 'storeServiceOptionValue'])->name('services.option-values.store')->middleware('permission:services.edit');
    Route::delete('/services/option-values/{value}', [OperationsController::class, 'deleteServiceOptionValue'])->name('services.option-values.delete')->middleware('permission:services.delete');

    // Stylist Levels & Pricing
    Route::get('/stylist-levels', [OperationsController::class, 'stylistLevels'])->name('stylist-levels')->middleware('permission:stylist_levels.view');
    Route::post('/stylist-levels', [OperationsController::class, 'storeStylistLevel'])->name('stylist-levels.store')->middleware('permission:stylist_levels.create');

    // Packages (Bundles & Prepaid)
    Route::get('/packages', [OperationsController::class, 'packages'])->name('packages')->middleware('permission:packages.view');
    Route::post('/packages', [OperationsController::class, 'storePackage'])->name('packages.store')->middleware('permission:packages.create');
    Route::put('/packages/{package}', [OperationsController::class, 'updatePackage'])->name('packages.update')->middleware('permission:packages.edit');
    Route::patch('/packages/{package}/toggle-status', [OperationsController::class, 'togglePackageStatus'])->name('packages.toggle-status')->middleware('permission:packages.edit');
    Route::delete('/packages/{package}', [OperationsController::class, 'deletePackage'])->name('packages.delete')->middleware('permission:packages.delete');

    Route::get('/staff', [OperationsController::class, 'staff'])->name('staff')->middleware('permission:staff.view');
    Route::post('/staff', [OperationsController::class, 'storeStaff'])->name('staff.store')->middleware('permission:staff.create');
    Route::get('/staff/{staff}', [OperationsController::class, 'showStaff'])->name('staff.show')->middleware('permission:staff.view');
    Route::get('/staff/{staff}/edit', [OperationsController::class, 'editStaff'])->name('staff.edit')->middleware('permission:staff.edit');
    Route::put('/staff/{staff}', [OperationsController::class, 'updateStaff'])->name('staff.update')->middleware('permission:staff.edit');
    Route::patch('/staff/{staff}/toggle-status', [OperationsController::class, 'toggleStaffStatus'])->name('staff.toggle-status')->middleware('permission:staff.edit');
    
    // Employee Job Positions & Compensation Defaults
    Route::get('/job-positions', [OperationsController::class, 'jobPositions'])->name('job-positions')->middleware('permission:staff.view');
    Route::post('/job-positions', [OperationsController::class, 'storeJobPosition'])->name('job-positions.store')->middleware('permission:staff.create|staff.edit');
    Route::put('/job-positions/{position}', [OperationsController::class, 'updateJobPosition'])->name('job-positions.update')->middleware('permission:staff.edit');
    Route::delete('/job-positions/{position}', [OperationsController::class, 'destroyJobPosition'])->name('job-positions.destroy')->middleware('permission:staff.delete|staff.edit');
    Route::post('/job-positions/template', [OperationsController::class, 'instantiateJobPositionTemplate'])->name('job-positions.template')->middleware('permission:staff.create|staff.edit');
    
    // Branches
    Route::get('/branches', [OperationsController::class, 'branches'])->name('branches')->middleware('permission:branches.view');
    Route::post('/branches', [OperationsController::class, 'storeBranch'])->name('branches.store')->middleware('permission:branches.create');
    Route::put('/branches/{branch}', [OperationsController::class, 'updateBranch'])->name('branches.update')->middleware('permission:branches.edit');
    Route::patch('/branches/{branch}/toggle-status', [OperationsController::class, 'toggleBranchStatus'])->name('branches.toggle-status')->middleware('permission:branches.edit');

    // Customers
    Route::put('/customers/{customer}', [OperationsController::class, 'updateCustomer'])->name('customers.update')->middleware('permission:customers.edit');

    // Appointments
    Route::post('/appointments', [OperationsController::class, 'storeAppointment'])->name('appointments.store')->middleware('permission:appointments.create');
    Route::put('/appointments/{appointment}', [OperationsController::class, 'updateAppointment'])->name('appointments.update')->middleware('permission:appointments.edit');
    Route::post('/appointments/{appointment}/status', [OperationsController::class, 'updateAppointmentStatus'])->name('appointments.status')->middleware('permission:appointments.edit');
    Route::get('/rooms-resources', [OperationsController::class, 'roomsResources'])->name('rooms-resources')->middleware('permission:rooms_resources.view');
    Route::post('/rooms', [OperationsController::class, 'storeRoom'])->name('rooms.store')->middleware('permission:rooms_resources.create');
    Route::post('/resources', [OperationsController::class, 'storeResource'])->name('resources.store')->middleware('permission:rooms_resources.create');
    Route::get('/waitlist', [OperationsController::class, 'waitlist'])->name('waitlist')->middleware('permission:waitlist.view');
    Route::post('/waitlist', [OperationsController::class, 'storeWaitlist'])->name('waitlist.store')->middleware('permission:waitlist.create');
    Route::post('/waitlist/{waitlist}/status', [OperationsController::class, 'updateWaitlistStatus'])->name('waitlist.status')->middleware('permission:waitlist.edit');
});

// Finance Module
Route::prefix('finance')->name('finance.')->group(function () {
    Route::get('/overview', [FinanceController::class, 'overview'])->name('overview')->middleware('permission:finance_overview.view');
    Route::get('/sales', [FinanceController::class, 'sales'])->name('sales')->middleware('permission:finance_sales.view');
    
    // Incomes (Module 2)
    Route::get('/incomes', [IncomeController::class, 'index'])->name('incomes.index')->middleware('permission:finance_overview.view');
    Route::post('/incomes', [IncomeController::class, 'store'])->name('incomes.store')->middleware('permission:finance_expenses.create|finance_overview.view');
    Route::delete('/incomes/{income}', [IncomeController::class, 'destroy'])->name('incomes.destroy')->middleware('permission:finance_expenses.delete|finance_overview.view');
    Route::get('/incomes/categories', [IncomeController::class, 'categories'])->name('incomes.categories')->middleware('permission:finance_overview.view');
    Route::post('/incomes/categories', [IncomeController::class, 'storeCategory'])->name('incomes.categories.store')->middleware('permission:finance_overview.view');

    // Unified Payments (Module 4)
    Route::get('/payments', [FinanceController::class, 'payments'])->name('payments.index')->middleware('permission:finance_overview.view');

    // Company Statements & Cashbook (Module 5)
    Route::get('/statements', [StatementController::class, 'index'])->name('statements.index')->middleware('permission:finance_overview.view');
    Route::post('/statements/transfer', [StatementController::class, 'storeTransfer'])->name('statements.transfer')->middleware('permission:finance_overview.view');
    Route::get('/statements/export', [StatementController::class, 'export'])->name('statements.export')->middleware('permission:finance_overview.view');

    // Supplier Bills & AP (Module 6)
    Route::get('/supplier-bills', [FinanceController::class, 'supplierBills'])->name('supplier-bills.index')->middleware('permission:finance_expenses.view');
    Route::post('/supplier-bills/{bill}/pay', [FinanceController::class, 'paySupplierBill'])->name('supplier-bills.pay')->middleware('permission:finance_expenses.approve|finance_expenses.create');

    // Operating Expenses (Module 3 & 10)
    Route::get('/expenses', [FinanceController::class, 'expenses'])->name('expenses')->middleware('permission:finance_expenses.view');
    Route::post('/expenses', [FinanceController::class, 'storeExpense'])->name('expenses.store')->middleware('permission:finance_expenses.create');
    Route::post('/expenses/{expense}/pay', [FinanceController::class, 'payExpense'])->name('expenses.pay')->middleware('permission:finance_expenses.approve|finance_expenses.create');
    Route::get('/expenses/{expense}/receipt', [FinanceController::class, 'downloadReceipt'])->name('expenses.receipt')->middleware('permission:finance_expenses.view');
    Route::post('/expenses/{expense}/status', [FinanceController::class, 'updateExpenseStatus'])->name('expenses.status')->middleware('permission:finance_expenses.approve|finance_expenses.edit');

    // Payroll & Disbursements (Module 7)
    Route::get('/payroll', [FinanceController::class, 'payroll'])->name('payroll')->middleware('permission:finance_payroll.view');
    Route::post('/payroll/run', [FinanceController::class, 'runPayroll'])->name('payroll.run')->middleware('permission:finance_payroll.approve|finance_payroll.create');
    Route::post('/payroll/approve', [FinanceController::class, 'approvePayroll'])->name('payroll.approve')->middleware('permission:finance_payroll.approve');
    Route::post('/payroll/{run}/disburse', [FinanceController::class, 'disbursePayroll'])->name('payroll.disburse')->middleware('permission:finance_payroll.approve');

    // Commissions & Payouts
    Route::get('/commissions', [FinanceController::class, 'commissions'])->name('commissions')->middleware('permission:finance_commissions.view');
    Route::post('/commissions/rules', [FinanceController::class, 'storeCommissionRule'])->name('commissions.rules.store')->middleware('permission:finance_commissions.edit');
    Route::post('/commissions/{commission}/status', [FinanceController::class, 'updateCommissionStatus'])->name('commissions.status')->middleware('permission:finance_commissions.approve');
    Route::post('/commissions/payout', [FinanceController::class, 'payoutCommissions'])->name('commissions.payout')->middleware('permission:finance_commissions.approve');

    // Refunds
    Route::get('/refunds', [FinanceController::class, 'refunds'])->name('refunds')->middleware('permission:finance_refunds.view');
    Route::post('/refunds', [FinanceController::class, 'storeRefund'])->name('refunds.store')->middleware('permission:finance_refunds.create');

    // Payment Methods Configuration (Settings)
    Route::get('/payment-methods', [PaymentMethodController::class, 'index'])->name('payment-methods.index')->middleware('permission:admin_finance_rules.view|finance_overview.view');
    Route::post('/payment-methods', [PaymentMethodController::class, 'store'])->name('payment-methods.store')->middleware('permission:admin_finance_rules.edit');
    Route::post('/payment-methods/{method}/toggle', [PaymentMethodController::class, 'toggle'])->name('payment-methods.toggle')->middleware('permission:admin_finance_rules.edit');

    // Rules & Admin Settings
    Route::get('/settings', [AdminController::class, 'financeSettings'])->name('settings')->middleware('permission:admin_finance_rules.view');
    Route::post('/settings', [AdminController::class, 'updateFinanceSettings'])->name('settings.update')->middleware('permission:admin_finance_rules.edit');
    Route::get('/rules-settings', [AdminController::class, 'financeSettings'])->name('rules-settings')->middleware('permission:admin_finance_rules.view');
});

// Inventory Module
Route::prefix('inventory')->name('inventory.')->group(function () {
    Route::get('/products', [InventoryController::class, 'products'])->name('products')->middleware('permission:inventory_products.view');
    Route::post('/products', [InventoryController::class, 'storeProduct'])->name('products.store')->middleware('permission:inventory_products.create');
    Route::post('/products/{product}/update', [InventoryController::class, 'updateProduct'])->name('products.update')->middleware('permission:inventory_products.edit');
    Route::delete('/products/{product}/image', [InventoryController::class, 'deleteProductImage'])->name('products.image.delete')->middleware('permission:inventory_products.delete');
    Route::get('/stock', [InventoryController::class, 'stock'])->name('stock')->middleware('permission:inventory_stock.view');
    Route::post('/stock/adjust', [InventoryController::class, 'adjustStock'])->name('stock.adjust')->middleware('permission:inventory_stock.edit');
    Route::get('/suppliers', [InventoryController::class, 'suppliers'])->name('suppliers')->middleware('permission:inventory_suppliers.view');
    Route::post('/suppliers', [InventoryController::class, 'storeSupplier'])->name('suppliers.store')->middleware('permission:inventory_suppliers.create');
    Route::get('/purchase-orders', [InventoryController::class, 'purchaseOrders'])->name('purchase-orders')->middleware('permission:inventory_purchase_orders.view');
    Route::get('/purchase-orders/{order}', [InventoryController::class, 'showPurchaseOrder'])->name('purchase-orders.show')->middleware('permission:inventory_purchase_orders.view');
    Route::post('/purchase-orders', [InventoryController::class, 'storePurchaseOrder'])->name('purchase-orders.store')->middleware('permission:inventory_purchase_orders.create');
    Route::post('/purchase-orders/{order}/update', [InventoryController::class, 'updatePurchaseOrder'])->name('purchase-orders.update')->middleware('permission:inventory_purchase_orders.edit');
    Route::post('/purchase-orders/{order}/status', [InventoryController::class, 'updatePurchaseOrderStatus'])->name('purchase-orders.status')->middleware('permission:inventory_purchase_orders.approve');
    Route::post('/purchase-orders/{order}/receive', [InventoryController::class, 'receivePurchaseOrder'])->name('purchase-orders.receive')->middleware('permission:inventory_purchase_orders.approve');
    Route::get('/stock-transfers', [InventoryController::class, 'stockTransfers'])->name('stock-transfers')->middleware('permission:inventory_transfers.view');
    Route::post('/stock-transfers', [InventoryController::class, 'storeStockTransfer'])->name('stock-transfers.store')->middleware('permission:inventory_transfers.create');
});

// AI Automation Module
Route::prefix('ai')->name('ai.')->middleware(['permission:ai_command_center.view'])->group(function () {
    Route::get('/command-center', [AiAutomationController::class, 'commandCenter'])->name('command-center');
    Route::get('/receptionist', [AiAutomationController::class, 'receptionist'])->name('receptionist');
    Route::get('/call-agent', [AiAutomationController::class, 'callAgent'])->name('call-agent');
    Route::get('/chat-agent', [AiAutomationController::class, 'chatAgent'])->name('chat-agent');
    Route::post('/chat', [AiAutomationController::class, 'chat'])->name('chat');
    Route::post('/call-webhook', [AiAutomationController::class, 'callWebhook'])->name('call-webhook');
    Route::get('/conversations', [AiAutomationController::class, 'conversations'])->name('conversations');
    Route::get('/workflows', [AiAutomationController::class, 'workflows'])->name('workflows');
    Route::post('/workflows/{workflow}/execute', [AiAutomationController::class, 'executeWorkflow'])->name('workflows.execute');
});

// Marketing Module
Route::prefix('marketing')->name('marketing.')->middleware(['permission:marketing_offers.view|marketing_campaigns.view'])->group(function () {
    Route::get('/offers', [MarketingController::class, 'offers'])->name('offers');
    Route::post('/offers', [MarketingController::class, 'storeOffer'])->name('offers.store');
    Route::get('/loyalty', [MarketingController::class, 'loyalty'])->name('loyalty');
    Route::get('/memberships', [MarketingController::class, 'memberships'])->name('memberships');
    Route::post('/memberships', [MarketingController::class, 'storeMembership'])->name('memberships.store');
    Route::get('/campaigns', [MarketingController::class, 'campaigns'])->name('campaigns');
    Route::post('/campaigns', [MarketingController::class, 'storeCampaign'])->name('campaigns.store');
    Route::get('/reviews', [App\Http\Controllers\ReviewsReputationController::class, 'index'])->name('reviews');
    Route::post('/reviews/{review}/respond', [App\Http\Controllers\ReviewsReputationController::class, 'respond'])->name('reviews.respond');
    Route::post('/reviews/{review}/moderate', [App\Http\Controllers\ReviewsReputationController::class, 'moderate'])->name('reviews.moderate');
});

// Reports Module
Route::prefix('reports')->name('reports.')->middleware(['permission:reports_business.view'])->group(function () {
    Route::get('/business', [ReportsController::class, 'business'])->name('business');
    Route::get('/ai', [ReportsController::class, 'ai'])->name('ai');
    Route::get('/export', [ReportsController::class, 'export'])->name('export');
});

// Administration Module (Company Admin & Users)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/users', [AdminController::class, 'users'])->name('users')->middleware('permission:admin_users.view');
    Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store')->middleware('permission:admin_users.create');
    Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update')->middleware('permission:admin_users.edit');
    Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy')->middleware('permission:admin_users.delete');
    Route::patch('/users/{user}/toggle-status', [AdminController::class, 'toggleUserStatus'])->name('users.toggle-status')->middleware('permission:admin_users.edit');
    Route::post('/users/{user}/reset-password', [AdminController::class, 'resetUserPassword'])->name('users.reset-password')->middleware('permission:admin_users.edit');
    Route::get('/roles', [AdminController::class, 'roles'])->name('roles')->middleware('permission:admin_roles.view');
    Route::post('/roles', [AdminController::class, 'storeRole'])->name('roles.store')->middleware('permission:admin_roles.create');
    Route::put('/roles/{role}', [AdminController::class, 'updateRole'])->name('roles.update')->middleware('permission:admin_roles.edit');
    Route::post('/roles/{role}/permissions', [AdminController::class, 'updateRolePermissions'])->name('roles.permissions.update')->middleware('permission:admin_roles.edit');
    Route::post('/roles/{role}/duplicate', [AdminController::class, 'duplicateRole'])->name('roles.duplicate')->middleware('permission:admin_roles.create');
    Route::patch('/roles/{role}/toggle-status', [AdminController::class, 'toggleRoleStatus'])->name('roles.toggle-status')->middleware('permission:admin_roles.edit');
    Route::delete('/roles/{role}', [AdminController::class, 'destroyRole'])->name('roles.destroy')->middleware('permission:admin_roles.delete');
    Route::get('/activity-log', [AdminController::class, 'activityLog'])->name('activity-log')->middleware('permission:admin_activity_log.view');
    Route::get('/settings', [AdminController::class, 'settings'])->name('settings')->middleware('permission:admin_settings.view');
    Route::post('/settings', [AdminController::class, 'updateSettings'])->name('settings.update')->middleware('permission:admin_settings.edit');
    Route::get('/settings/finance', [AdminController::class, 'financeSettings'])->name('finance-settings')->middleware('permission:admin_finance_rules.view');
    Route::post('/settings/finance', [AdminController::class, 'updateFinanceSettings'])->name('finance-settings.update')->middleware('permission:admin_finance_rules.edit');
    Route::get('/settings/website', [AdminController::class, 'websiteSettings'])->name('website-settings')->middleware('permission:admin_website_settings.view');
    Route::post('/settings/website', [AdminController::class, 'updateWebsiteSettings'])->name('website-settings.update')->middleware('permission:admin_website_settings.edit');
});

    // Context Switcher Helpers (Strictly Authenticated & Authorized)
    Route::post('/switch-branch/{branch}', function (\App\Models\Branch $branch) {
        $user = auth()->user();
        if (!$user) {
            abort(401, 'Unauthenticated.');
        }

        $activeTenantId = $user->isSuperAdmin()
            ? (session('impersonated_tenant_id') ?? $branch->tenant_id)
            : (session('active_tenant_id') ?? $user->tenants()->wherePivot('status', 'active')->value('tenants.id'));

        // Verify that the branch belongs to the user's active tenant
        if ((int) $branch->tenant_id !== (int) $activeTenantId) {
            abort(403, 'Unauthorized cross-company branch access attempt.');
        }

        // Verify user has permission/access to this branch
        if (!$user->isSuperAdmin() && !$user->hasBranchAccess($branch->id)) {
            abort(403, 'Unauthorized branch access attempt: You are not assigned to this branch.');
        }

        session(['active_branch_id' => $branch->id]);
        return back()->with('info', "Active branch switched to '{$branch->name}'");
    })->name('switch-branch');

    Route::post('/switch-tenant/{tenant}', function (\App\Models\Tenant $tenant) {
        $user = auth()->user();
        if (!$user) {
            abort(401, 'Unauthenticated.');
        }

        if (!$user->isSuperAdmin()) {
            if (!$user->belongsToTenant($tenant->id)) {
                abort(403, 'Unauthorized company access attempt: You do not have active membership in this company.');
            }
            if ($tenant->status !== 'active') {
                abort(403, "Company '{$tenant->business_name}' is currently {$tenant->status}. Access denied.");
            }
            session(['active_tenant_id' => $tenant->id]);
        } else {
            session(['impersonated_tenant_id' => $tenant->id]);
        }

        // Reset active branch to primary branch of new tenant to prevent cross-company branch bleed
        $primaryBranch = $tenant->branches()->where('is_main_branch', true)->first()
            ?? $tenant->branches()->first();
        session(['active_branch_id' => $primaryBranch?->id]);

        \App\Services\TenantContext::setTenant($tenant);

        return redirect()->route('dashboard')->with('info', "Switched to '{$tenant->business_name}'");
    })->name('switch-tenant');
});

// Platform Super Admin Routes
Route::prefix('super-admin')->name('super-admin.')->group(function () {
    Route::middleware(['super_admin'])->group(function () {
        // Legacy route kept for backwards compatibility
        Route::get('/tenants', [SuperAdminController::class, 'tenants'])->name('tenants');
        Route::get('/dashboard', [SuperAdminController::class, 'dashboard'])->name('dashboard');

        // Companies Management
        Route::get('/companies', [SuperAdminController::class, 'companies'])->name('companies.index');
        Route::get('/companies/create', [SuperAdminController::class, 'createCompany'])->name('companies.create');
        Route::post('/companies', [SuperAdminController::class, 'storeCompany'])->name('companies.store');
        Route::get('/companies/{company}', [SuperAdminController::class, 'showCompany'])->name('companies.show');
        Route::get('/companies/{company}/edit', [SuperAdminController::class, 'editCompany'])->name('companies.edit');
        Route::put('/companies/{company}', [SuperAdminController::class, 'updateCompany'])->name('companies.update');
        Route::post('/companies/{company}/toggle-status', [SuperAdminController::class, 'toggleCompanyStatus'])->name('companies.toggle-status');
        Route::post('/companies/{company}/impersonate', [SuperAdminController::class, 'impersonate'])->name('companies.impersonate');
        Route::get('/impersonate/{company}', [SuperAdminController::class, 'impersonate'])->name('impersonate');
        Route::post('/stop-impersonating', [SuperAdminController::class, 'stopImpersonating'])->name('stop-impersonating');
        Route::get('/stop-impersonating', [SuperAdminController::class, 'stopImpersonating'])->name('stop-impersonating.get');

        // Company Admins Management
        Route::get('/company-admins', [SuperAdminController::class, 'companyAdmins'])->name('company-admins');
        Route::post('/company-admins', [SuperAdminController::class, 'storeCompanyAdmin'])->name('company-admins.store');
        Route::post('/company-admins/assign', [SuperAdminController::class, 'assignAdminToCompany'])->name('company-admins.assign');
        Route::post('/company-admins/{user}/regenerate-invite', [SuperAdminController::class, 'regenerateInvite'])->name('company-admins.regenerate-invite');

        // Platform Users Management
        Route::get('/users', [SuperAdminController::class, 'users'])->name('users');
        Route::post('/users/super-admin', [SuperAdminController::class, 'storeSuperAdmin'])->name('users.store-super-admin');

        // Platform Settings & Telemetry
        Route::get('/settings', [SuperAdminController::class, 'settings'])->name('settings');
        Route::post('/settings', [SuperAdminController::class, 'updateSettings'])->name('settings.update');

        // Platform Reports & Audit Logs
        Route::get('/reports', [SuperAdminController::class, 'reports'])->name('reports');
        Route::get('/audit-logs', [SuperAdminController::class, 'auditLogs'])->name('audit-logs');
    });
});

// Customer Public Booking Portal
Route::get('/booking', [BookingPortalController::class, 'index'])->name('booking.index');
Route::post('/booking', [BookingPortalController::class, 'book'])->name('booking.store');
Route::get('/booking/available-slots', [BookingPortalController::class, 'availableSlots'])->name('booking.slots');

// Client Portal Tokenized Review Invitations
Route::get('/client-portal/review/{token}', [App\Http\Controllers\ClientPortalController::class, 'reviewInvite'])->name('client-portal.review');
Route::post('/client-portal/review/{token}', [App\Http\Controllers\ClientPortalController::class, 'submitReviewInvite'])->name('client-portal.review.submit');

// Company Settings - API Credentials
Route::prefix('settings')->name('settings.')->middleware(['permission:admin_settings.view|admin_settings.edit'])->group(function () {
    Route::get('/api-credentials', [App\Http\Controllers\ApiCredentialController::class, 'index'])->name('api-credentials');
    Route::post('/api-credentials', [App\Http\Controllers\ApiCredentialController::class, 'store'])->name('api-credentials.store');
    Route::delete('/api-credentials/{id}', [App\Http\Controllers\ApiCredentialController::class, 'destroy'])->name('api-credentials.destroy');
});


