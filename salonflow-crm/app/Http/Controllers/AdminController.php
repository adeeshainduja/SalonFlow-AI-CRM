<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\User;
use App\Services\AuditService;
use App\Services\CommissionCalculationService;
use App\Services\CompanyFinanceSettingsService;
use App\Services\DemoDataProvider;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    protected function getContext(Request $request): array
    {
        $tenant = TenantContext::getTenant();

        if (!$tenant) {
            $tenantId = session('active_tenant_id') ?? session('impersonated_tenant_id') ?? $request->query('tenant_id');
            if ($tenantId) {
                $tenant = Tenant::find($tenantId);
            }
        }

        if (!$tenant && auth()->check() && !auth()->user()->isSuperAdmin()) {
            $tenant = auth()->user()->tenants()->wherePivot('status', 'active')->first();
        }

        if (!$tenant && auth()->check() && auth()->user()->isSuperAdmin()) {
            $tenant = Tenant::first();
        }

        if (!$tenant) {
            abort(403, 'No company context selected or available.');
        }

        TenantContext::setTenant($tenant);

        $currentTenant = [
            'id' => $tenant->id,
            'slug' => $tenant->name,
            'name' => $tenant->business_name,
            'domain' => $tenant->name . '.salonflow.io',
            'currency' => $tenant->currency === 'EUR' ? '€' : ($tenant->currency === 'GBP' ? '£' : ($tenant->currency === 'LKR' ? 'LKR ' : '$')),
            'currency_code' => $tenant->currency ?: 'USD',
            'timezone' => $tenant->timezone,
            'phone' => $tenant->phone ?? '',
            'email' => $tenant->email,
            'address' => $tenant->address ?? '',
            'logo' => $tenant->logo ?? '/images/logo-alpha.png',
            'branches_count' => 0,
            'status' => $tenant->status,
            'created_at' => $tenant->created_at->format('Y-m-d'),
        ];

        $branchModels = $tenant->branches()->withCount('staff')->get();
        $currentTenant['branches_count'] = $branchModels->count();

        $branches = $branchModels->map(function (Branch $b): array {
            return [
                'id' => $b->id,
                'tenant_id' => $b->tenant_id,
                'name' => $b->name,
                'code' => 'BR-' . $b->id,
                'address' => $b->address ?? '',
                'phone' => $b->phone ?? '',
                'email' => $b->email ?? '',
                'is_main' => (bool) $b->is_main_branch,
                'staff_count' => (int) ($b->staff_count ?? 0),
                'chairs' => 8,
                'status' => $b->status,
                'hours' => '08:30 AM - 08:30 PM',
            ];
        })->toArray();

        $activeBranchId = session('active_branch_id');
        $currentBranch = null;
        if ($activeBranchId) {
            foreach ($branches as $b) {
                if ($b['id'] == $activeBranchId) {
                    $currentBranch = $b;
                    break;
                }
            }
        }
        if (!$currentBranch && !empty($branches)) {
            $currentBranch = $branches[0];
        }

        return compact('currentTenant', 'branches', 'currentBranch');
    }

    public function users(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $dbUsers = User::whereHas('tenants', function ($q) use ($tenantId) {
            $q->where('tenants.id', $tenantId);
        })->with(['roles' => function ($q) use ($tenantId) {
            $q->wherePivot('tenant_id', $tenantId);
        }, 'staff.branches'])->get();

        $users = [];
        foreach ($dbUsers as $u) {
            $roleName = $u->roles->first()?->display_name ?? ($u->isOwnerOfTenant($tenantId) ? 'Salon Owner' : 'Staff');
            $staff = $u->staff->first();
            $branchName = 'All Branches';
            if ($staff && $staff->branches->isNotEmpty()) {
                $branchName = $staff->branches->pluck('name')->join(', ');
            }

            $users[] = [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->phone ?? '',
                'role' => $roleName,
                'role_id' => $u->roles->first()?->id ?? null,
                'branch' => $branchName,
                'branch_id' => $staff?->branches?->first()?->id ?? null,
                'status' => ucfirst($u->status),
                'raw_status' => strtolower($u->status),
                'last_active' => 'Active Now',
                'avatar' => strtoupper(substr($u->name, 0, 2)),
                'is_owner' => $u->isOwnerOfTenant($tenantId),
                'is_super_admin' => $u->isSuperAdmin(),
            ];
        }

        // No users found -> empty array
        // Handled naturally by blade view empty state

        // Available roles for assignment
        $availableRoles = Role::where(function ($q) use ($tenantId) {
            $q->whereNull('tenant_id')->orWhere('tenant_id', $tenantId);
        })->get();

        $availableBranches = Branch::where('tenant_id', $tenantId)->get();

        return view('admin.users', array_merge($ctx, compact('users', 'availableRoles', 'availableBranches')));
    }

    /**
     * Store a new company user with direct email and password authentication
     */
    public function storeUser(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $tenant = Tenant::findOrFail($tenantId);

        // Security check: Company Admin cannot create Super Admin users
        if ($request->has('is_super_admin') && $request->boolean('is_super_admin')) {
            abort(403, 'Security violation: Company administrators cannot grant Super Admin privileges.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role_id' => ['required', 'exists:roles,id'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        // Security check: Prevent assigning platform super admin roles
        $role = Role::findOrFail($validated['role_id']);
        if ($role->name === 'Platform Super Admin' || $role->name === 'Super Admin' || $role->name === 'super_admin') {
            abort(403, 'Security violation: Company administrators cannot grant Super Admin privileges.');
        }

        // Email conflict check within current tenant
        $existingUser = User::where('email', $validated['email'])->first();
        if ($existingUser && $tenant->users()->where('users.id', $existingUser->id)->exists()) {
            return back()->withInput()->withErrors([
                'email' => "A user with email '{$validated['email']}' already belongs to this company.",
            ]);
        }

        $user = null;

        DB::transaction(function () use ($validated, $tenant, $role, &$user) {
            $user = User::where('email', $validated['email'])->first();
            if (!$user) {
                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'password' => Hash::make($validated['password']),
                    'status' => $validated['status'],
                    'is_super_admin' => false,
                    'email_verified_at' => now(),
                ]);
            }

            // Attach user to tenant with assigned status
            $tenant->users()->syncWithoutDetaching([
                $user->id => ['is_owner' => false, 'status' => $validated['status']],
            ]);

            // Assign role scoped to tenant
            $user->roles()->syncWithoutDetaching([
                $validated['role_id'] => ['tenant_id' => $tenant->id],
            ]);

            // If specific branch selected, link staff record
            if (!empty($validated['branch_id'])) {
                $staff = Staff::firstOrCreate(
                    ['tenant_id' => $tenant->id, 'user_id' => $user->id],
                    [
                        'first_name' => explode(' ', $user->name)[0],
                        'last_name' => explode(' ', $user->name)[1] ?? '',
                        'email' => $user->email,
                        'phone' => $user->phone,
                        'job_title' => $role->display_name ?: $role->name,
                        'is_active' => $validated['status'] === 'active',
                    ]
                );

                $staff->branches()->syncWithoutDetaching([
                    $validated['branch_id'] => ['is_primary' => true],
                ]);
            }

            AuditService::log(
                action: 'company_user_created',
                entityType: 'User',
                entityId: $user->id,
                oldValues: null,
                newValues: [
                    'tenant_id' => $tenant->id,
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'role_id' => $validated['role_id'],
                    'branch_id' => $validated['branch_id'] ?? null,
                    'status' => $validated['status'],
                ],
                tenantId: $tenant->id,
                userId: auth()->id()
            );
        });

        return back()->with('success', "User '{$user->name}' created successfully! The user can now log in immediately using their email and password.");
    }

    /**
     * Authorized password reset for company user
     */
    public function resetUserPassword(Request $request, User $user)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if (!$user->tenants()->where('tenants.id', $tenantId)->exists()) {
            abort(403, 'User does not belong to this company.');
        }

        if ($user->isSuperAdmin() && !auth()->user()->isSuperAdmin()) {
            abort(403, 'Cannot modify Super Admin accounts.');
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ]);

        AuditService::log(
            action: 'user_password_reset_by_admin',
            entityType: 'User',
            entityId: $user->id,
            oldValues: null,
            newValues: ['reset_by_admin_id' => auth()->id()],
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Password for user '{$user->name}' has been reset successfully.");
    }

    public function updateUser(Request $request, User $user)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if (!$user->tenants()->where('tenants.id', $tenantId)->exists()) {
            abort(403, 'User does not belong to this company.');
        }

        if ($user->isSuperAdmin() && !auth()->user()->isSuperAdmin()) {
            abort(403, 'Cannot modify Super Admin accounts.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'role_id' => ['required', 'exists:roles,id'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        DB::transaction(function () use ($user, $validated, $tenantId) {
            $user->update([
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?? $user->phone,
                'status' => $validated['status'],
            ]);

            $user->tenants()->updateExistingPivot($tenantId, [
                'status' => $validated['status'],
            ]);

            $user->roles()->wherePivot('tenant_id', $tenantId)->detach();
            $user->roles()->attach($validated['role_id'], ['tenant_id' => $tenantId]);

            if (!empty($validated['branch_id'])) {
                $staff = $user->staff()->where('tenant_id', $tenantId)->first();
                if ($staff) {
                    $staff->branches()->sync([$validated['branch_id'] => ['is_primary' => true]]);
                }
            }

            AuditService::log(
                action: 'company_user_updated',
                entityType: 'User',
                entityId: $user->id,
                oldValues: null,
                newValues: [
                    'user_id' => $user->id,
                    'tenant_id' => $tenantId,
                    'role_id' => $validated['role_id'],
                    'status' => $validated['status'],
                ],
                tenantId: $tenantId,
                userId: auth()->id()
            );
        });

        return back()->with('success', "User '{$user->name}' updated successfully.");
    }

    public function toggleUserStatus(Request $request, User $user)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if (!$user->tenants()->where('tenants.id', $tenantId)->exists()) {
            abort(403, 'User does not belong to this company.');
        }

        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        if ($user->isSuperAdmin() && !auth()->user()->isSuperAdmin()) {
            abort(403, 'Cannot modify Super Admin accounts.');
        }

        $newStatus = $user->status === 'active' ? 'inactive' : 'active';

        $user->update(['status' => $newStatus]);
        $user->tenants()->updateExistingPivot($tenantId, ['status' => $newStatus]);

        AuditService::log(
            action: $newStatus === 'active' ? 'user_activated' : 'user_deactivated',
            entityType: 'User',
            entityId: $user->id,
            oldValues: ['status' => $user->status],
            newValues: ['status' => $newStatus],
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "User '{$user->name}' is now {$newStatus}.");
    }

    public function roles(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $dbRoles = Role::where(function ($q) use ($tenantId) {
            $q->whereNull('tenant_id')->orWhere('tenant_id', $tenantId);
        })->with(['permissions'])->withCount(['users' => function ($q) use ($tenantId) {
            $q->where('role_user.tenant_id', $tenantId);
        }])->get();

        $roles = [];
        foreach ($dbRoles as $r) {
            $roles[] = [
                'id' => $r->id,
                'name' => $r->display_name ?: $r->name,
                'slug' => $r->name,
                'users_count' => $r->users_count,
                'description' => $r->description ?? 'Custom company role.',
                'is_system' => (bool) $r->is_system,
                'tenant_id' => $r->tenant_id,
                'permissions' => $r->permissions->pluck('name')->toArray(),
            ];
        }

        $allPermissions = Permission::orderBy('module')->get()->groupBy('module');

        $modules = [
            'POS & Checkout' => ['pos.access', 'pos.checkout', 'pos.refund'],
            'Appointments & Calendar' => ['appointments.view', 'appointments.create', 'appointments.update', 'appointments.cancel'],
            'Customers' => ['customers.view', 'customers.create', 'customers.update', 'customers.delete'],
            'Services' => ['services.view', 'services.manage'],
            'Staff & Schedules' => ['staff.view', 'staff.manage'],
            'Finance & Payroll' => ['finance.view_reports', 'finance.expenses', 'finance.payroll'],
            'Inventory & Stock' => ['inventory.view', 'inventory.manage', 'inventory.adjust'],
            'AI Operations' => ['ai.configure', 'ai.conversations'],
            'Settings & Branches' => ['settings.manage', 'settings.roles'],
        ];

        return view('admin.roles', array_merge($ctx, compact('roles', 'modules', 'allPermissions')));
    }

    /**
     * Create custom role for this tenant
     */
    public function storeRole(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['array'],
        ]);

        $role = Role::create([
            'tenant_id' => $tenantId,
            'name' => Str::slug($validated['name']),
            'display_name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_system' => false,
        ]);

        if (!empty($validated['permissions'])) {
            $permIds = Permission::whereIn('name', $validated['permissions'])->pluck('id');
            $role->permissions()->sync($permIds);
        }

        AuditService::log(
            action: 'custom_role_created',
            entityType: 'Role',
            entityId: $role->id,
            oldValues: null,
            newValues: [
                'name' => $role->name,
                'tenant_id' => $tenantId,
                'permissions' => $validated['permissions'] ?? [],
            ],
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Role '{$role->display_name}' created successfully.");
    }

    public function activityLog(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $dbLogs = AuditLog::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->with('user')
            ->latest('id')
            ->take(50)
            ->get();

        $logs = [];
        foreach ($dbLogs as $l) {
            $logs[] = [
                'id' => $l->id,
                'user' => $l->user ? $l->user->name : 'System / AI Agent',
                'action' => ucwords(str_replace('_', ' ', $l->action)),
                'entity' => $l->entity_type . ($l->entity_id ? ' #' . $l->entity_id : ''),
                'ip' => $l->ip_address ?? '127.0.0.1',
                'date' => $l->created_at->diffForHumans(),
            ];
        }

        // Handled naturally by blade view empty state

        return view('admin.activity-log', array_merge($ctx, compact('logs')));
    }

    public function settings(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $tenant = Tenant::with('settings')->find($tenantId);

        return view('admin.settings', array_merge($ctx, compact('tenant')));
    }

    public function updateSettings(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $tenant = Tenant::findOrFail($tenantId);

        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'timezone' => ['required', 'string', 'max:50'],
            'tax_rate' => ['nullable', 'numeric'],
            'appointment_buffer_minutes' => ['nullable', 'integer'],
        ]);

        $tenant->update([
            'business_name' => $validated['business_name'],
            'phone' => $validated['phone'],
            'address' => $validated['address'],
            'timezone' => $validated['timezone'],
        ]);

        if (isset($validated['tax_rate'])) {
            TenantSetting::updateOrCreate(
                ['tenant_id' => $tenant->id, 'key' => 'tax_rate'],
                ['value' => $validated['tax_rate'], 'group' => 'financial']
            );
        }

        if (isset($validated['appointment_buffer_minutes'])) {
            TenantSetting::updateOrCreate(
                ['tenant_id' => $tenant->id, 'key' => 'appointment_buffer_minutes'],
                ['value' => $validated['appointment_buffer_minutes'], 'group' => 'booking']
            );
        }

        AuditService::log(
            action: 'tenant_settings_updated',
            entityType: 'Tenant',
            entityId: $tenant->id,
            oldValues: null,
            newValues: $validated,
            tenantId: $tenant->id,
            userId: auth()->id()
        );

        return back()->with('success', 'Salon settings updated successfully.');
    }

    public function financeSettings(Request $request, CompanyFinanceSettingsService $financeService)
    {
        $user = auth()->user();
        $isSuperAdmin = $user && $user->isSuperAdmin();

        // If Super Admin provided a company via query param, enter company context
        if ($isSuperAdmin && $request->filled('tenant_id')) {
            $switchTenant = Tenant::find($request->tenant_id);
            if ($switchTenant) {
                session(['impersonated_tenant_id' => $switchTenant->id]);
                TenantContext::setTenant($switchTenant);
            }
        }

        $activeTenantId = session('impersonated_tenant_id') ?? session('active_tenant_id');

        // If Super Admin is in Platform Workspace without a selected company:
        if ($isSuperAdmin && !$activeTenantId) {
            $allCompanies = Tenant::orderBy('business_name')->get();
            $currentTenant = [
                'id' => null,
                'name' => 'Platform Workspace (All Companies)',
            ];
            $currentBranch = [
                'id' => null,
                'name' => 'All Branches',
            ];

            return view('admin.finance-settings', [
                'currentTenant' => $currentTenant,
                'currentBranch' => $currentBranch,
                'allCompanies' => $allCompanies,
                'requiresCompanySelection' => true,
                'settings' => [],
                'commissionRules' => [],
                'staffMembers' => collect(),
                'canEdit' => false,
            ]);
        }

        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $isCompanyAdmin = $user ? ($user->isCompanyAdmin($tenantId) || $user->isSuperAdmin()) : true;
        $canEdit = $isCompanyAdmin;

        // Security check: view permissions
        $canView = $canEdit || ($user && ($user->hasRole('Accountant', $tenantId) || $user->hasRole('Branch Manager', $tenantId) || $user->hasRole('Finance Manager', $tenantId) || $user->hasPermission('finance.view', $tenantId)));
        if ($user && !$canView && !$canEdit) {
            abort(403, 'Unauthorized to view company finance rules and settings.');
        }

        $settings = $financeService->getSettings($tenantId);
        $commissionRules = (new CommissionCalculationService())->getRules($tenantId);
        $staffMembers = Staff::where('tenant_id', $tenantId)->get();
        $allCompanies = $isSuperAdmin ? Tenant::orderBy('business_name')->get() : collect();

        return view('admin.finance-settings', array_merge($ctx, compact('settings', 'commissionRules', 'staffMembers', 'canEdit', 'allCompanies')));
    }

    public function updateFinanceSettings(Request $request, CompanyFinanceSettingsService $financeService)
    {
        $user = auth()->user();
        $isSuperAdmin = $user && $user->isSuperAdmin();

        if ($isSuperAdmin && $request->filled('tenant_id')) {
            $switchTenant = Tenant::find($request->tenant_id);
            if ($switchTenant) {
                session(['impersonated_tenant_id' => $switchTenant->id]);
                TenantContext::setTenant($switchTenant);
            }
        }

        $activeTenantId = session('impersonated_tenant_id') ?? session('active_tenant_id');

        if ($isSuperAdmin && !$activeTenantId) {
            return back()->with('error', 'Please select a company before attempting to save finance rules.');
        }

        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($user && !$user->isCompanyAdmin($tenantId) && !$user->isSuperAdmin()) {
            abort(403, 'Unauthorized. Only Company Admins and Super Admins in selected company context may edit Finance Rules.');
        }

        $validated = $request->validate([
            // General
            'currency' => ['required', 'string', 'max:10'],
            'financial_year_start' => ['required', 'integer', 'between:1,12'],
            'default_tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'tax_inclusive_pricing' => ['nullable', 'boolean'],
            'tax_calculation_basis' => ['nullable', 'string'],
            'tax_number' => ['nullable', 'string', 'max:50'],
            'invoice_prefix' => ['required', 'string', 'max:20'],
            'payment_terms_days' => ['required', 'integer', 'min:0'],
            'decimal_precision' => ['required', 'integer', 'between:0,4'],
            'rounding_policy' => ['required', 'string'],
            'default_payment_status' => ['required', 'string'],
            'expense_approval_threshold' => ['required', 'numeric', 'min:0'],

            // Commission
            'commission_enabled' => ['nullable', 'boolean'],
            'default_commission_method' => ['required', 'string'],
            'default_commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'commission_calculation_basis' => ['required', 'string'],
            'commission_trigger' => ['required', 'string'],
            'commission_approval_required' => ['nullable', 'boolean'],
            'commission_payout_frequency' => ['required', 'string'],
            'refund_adjustment_policy' => ['required', 'string'],
            'treatment_of_discounts' => ['required', 'string'],
            'treatment_of_charges' => ['required', 'string'],
            'treatment_of_taxes' => ['required', 'string'],
            'treatment_of_tips' => ['required', 'string'],
            'treatment_of_packages' => ['required', 'string'],

            // Payroll
            'payroll_method' => ['required', 'string'],
            'payroll_frequency' => ['required', 'string'],
            'default_salary_type' => ['required', 'string'],
            'attendance_required' => ['nullable', 'boolean'],
            'working_days_per_month' => ['required', 'integer', 'min:1', 'max:31'],
            'overtime_multiplier' => ['required', 'numeric', 'min:1'],
            'standard_monthly_base' => ['required', 'numeric', 'min:0'],
            'standard_allowance' => ['required', 'numeric', 'min:0'],
            'standard_deduction' => ['required', 'numeric', 'min:0'],
            'include_paid_commissions' => ['nullable', 'boolean'],

            // Profit Calculation
            'revenue_recognition_basis' => ['required', 'string'],
            'cogs_method' => ['required', 'string'],
            'service_consumable_cost_treatment' => ['required', 'string'],
            'operational_expense_allocation' => ['required', 'string'],
            'labor_cost_treatment' => ['required', 'string'],
            'refund_profit_treatment' => ['required', 'string'],
            'tax_profit_treatment' => ['required', 'string'],

            // Permissions
            'role_approve_discounts' => ['required', 'string'],
            'role_override_prices' => ['required', 'string'],
            'role_edit_commissions' => ['required', 'string'],
            'role_approve_refunds' => ['required', 'string'],
            'role_finalize_payroll' => ['required', 'string'],
            'role_approve_expenses' => ['required', 'string'],
            'role_change_finance_settings' => ['required', 'string'],

            // Effective date & reason
            'effective_date' => ['nullable', 'date'],
            'change_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['commission_enabled'] = $request->boolean('commission_enabled');
        $validated['commission_approval_required'] = $request->boolean('commission_approval_required');
        $validated['tax_inclusive_pricing'] = $request->boolean('tax_inclusive_pricing');
        $validated['attendance_required'] = $request->boolean('attendance_required');
        $validated['include_paid_commissions'] = $request->boolean('include_paid_commissions');
        $validated['effective_date'] = $validated['effective_date'] ?? now()->format('Y-m-d');

        $financeService->saveSettings(
            tenantId: $tenantId,
            newSettings: $validated,
            userId: auth()->id(),
            reason: $validated['change_reason'] ?? 'Company Finance Settings updated'
        );

        return back()->with('success', "Company finance calculation policies successfully updated and effective from {$validated['effective_date']}.");
    }

    public function websiteSettings(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $tenant = Tenant::findOrFail($tenantId);

        $websiteSettings = TenantSetting::where('tenant_id', $tenantId)
            ->where('group', 'website')
            ->pluck('value', 'key')
            ->toArray();

        $defaults = [
            'portal_title' => $tenant->business_name . ' - Online Booking',
            'custom_website_url' => '',
            'hero_tagline' => 'Luxury Hair, Skin & Wellness Experience',
            'accent_color' => '#161E54',
            'allow_stylist_selection' => 'true',
            'require_card_deposit' => 'false',
            'min_deposit_amount' => '25.00',
            'cancellation_notice_hours' => '24',
            'contact_email' => $tenant->email,
            'contact_phone' => $tenant->phone ?? '+1 (555) 000-0000',
            'announcement_banner' => 'Welcome to our online booking portal! Please arrive 10 minutes early.',
            'booking_enabled' => 'true',
        ];

        $settings = array_merge($defaults, $websiteSettings);

        $publicBookingUrl = !empty($settings['custom_website_url']) 
            ? $settings['custom_website_url'] 
            : route('booking.index', ['tenant_id' => $tenantId]);

        return view('admin.website-settings', array_merge($ctx, compact('tenant', 'settings', 'publicBookingUrl')));
    }

    public function updateWebsiteSettings(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'portal_title' => ['required', 'string', 'max:255'],
            'custom_website_url' => ['nullable', 'url', 'max:255'],
            'hero_tagline' => ['nullable', 'string', 'max:255'],
            'accent_color' => ['nullable', 'string', 'max:20'],
            'allow_stylist_selection' => ['nullable', 'string'],
            'require_card_deposit' => ['nullable', 'string'],
            'min_deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'cancellation_notice_hours' => ['nullable', 'integer', 'min:0', 'max:168'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'announcement_banner' => ['nullable', 'string', 'max:500'],
            'booking_enabled' => ['nullable', 'string'],
        ]);

        foreach ($validated as $key => $value) {
            TenantSetting::updateOrCreate(
                ['tenant_id' => $tenantId, 'key' => $key],
                ['value' => $value ?? '', 'group' => 'website']
            );
        }

        AuditService::log(
            action: 'website_settings_updated',
            entityType: 'TenantSetting',
            entityId: $tenantId,
            oldValues: null,
            newValues: $validated,
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', 'Website settings and public booking portal configuration updated successfully.');
    }
}
