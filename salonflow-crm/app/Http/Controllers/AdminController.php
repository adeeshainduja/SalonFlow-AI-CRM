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
                'role' => $roleName,
                'branch' => $branchName,
                'status' => ucfirst($u->status),
                'last_active' => 'Active Now',
                'avatar' => strtoupper(substr($u->name, 0, 2)),
                'is_owner' => $u->isOwnerOfTenant($tenantId),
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
     * Store and invite a new company user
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
            'role_id' => ['required', 'exists:roles,id'],
            'branch_id' => ['nullable', 'exists:branches,id'],
        ]);

        $invitationUrl = null;
        $user = null;

        DB::transaction(function () use ($validated, $tenant, &$invitationUrl, &$user) {
            $user = User::where('email', $validated['email'])->first();
            if (!$user) {
                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'password' => Hash::make(Str::random(32)),
                    'status' => 'active',
                    'is_super_admin' => false,
                ]);
            }

            // Attach user to tenant
            $tenant->users()->syncWithoutDetaching([
                $user->id => ['is_owner' => false, 'status' => 'active'],
            ]);

            // Assign role scoped to tenant
            $user->roles()->syncWithoutDetaching([
                $validated['role_id'] => ['tenant_id' => $tenant->id],
            ]);

            // If specific branch selected, assign staff link
            if (!empty($validated['branch_id'])) {
                $staff = Staff::firstOrCreate(
                    ['tenant_id' => $tenant->id, 'user_id' => $user->id],
                    [
                        'first_name' => explode(' ', $user->name)[0],
                        'last_name' => explode(' ', $user->name)[1] ?? '',
                        'email' => $user->email,
                        'phone' => $user->phone,
                        'job_title' => Role::find($validated['role_id'])?->name ?? 'Staff',
                        'is_active' => true,
                    ]
                );

                $staff->branches()->syncWithoutDetaching([
                    $validated['branch_id'] => ['is_primary' => true],
                ]);
            }

            // Create password setup invitation token
            $token = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => $token, 'created_at' => now()]
            );

            $invitationUrl = route('invitation.accept', ['token' => $token, 'email' => $user->email]);

            AuditService::log(
                action: 'company_user_invited',
                entityType: 'User',
                entityId: $user->id,
                oldValues: null,
                newValues: [
                    'tenant_id' => $tenant->id,
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'role_id' => $validated['role_id'],
                    'branch_id' => $validated['branch_id'] ?? null,
                ],
                tenantId: $tenant->id,
                userId: auth()->id()
            );
        });

        return back()
            ->with('success', "Invitation sent to {$user->email}!")
            ->with('invitation_url', $invitationUrl)
            ->with('invited_email', $user->email);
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
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $user = auth()->user();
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

        return view('admin.finance-settings', array_merge($ctx, compact('settings', 'commissionRules', 'staffMembers', 'canEdit')));
    }

    public function updateFinanceSettings(Request $request, CompanyFinanceSettingsService $financeService)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $user = auth()->user();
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
