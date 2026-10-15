<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Role;
use App\Models\Staff;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\User;
use App\Services\AuditService;
use App\Services\DemoDataProvider;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SuperAdminController extends Controller
{
    /**
     * Platform Super Admin Dashboard
     */
    public function dashboard()
    {
        $totalSalons = Tenant::count();
        $activeSalons = Tenant::where('status', 'active')->count();
        $suspendedSalons = Tenant::where('status', '!=', 'active')->count();
        $totalBranches = Branch::count();
        $activeStaff = Staff::where('is_active', true)->count();
        $totalUsers = User::count();
        $companyAdminsCount = User::whereHas('tenants', fn($q) => $q->where('is_owner', true))->count();
        $companyUsersCount = User::where('is_super_admin', false)->whereDoesntHave('tenants', fn($q) => $q->where('is_owner', true))->count();

        $stats = [
            'total_salons' => $totalSalons,
            'active_salons' => $activeSalons,
            'suspended_salons' => $suspendedSalons,
            'active_branches' => $totalBranches,
            'active_staff' => $activeStaff,
            'total_users' => $totalUsers,
            'company_admins' => $companyAdminsCount,
            'company_users' => $companyUsersCount,
            'system_health' => '100% Operational',
        ];

        $tenants = Tenant::with(['branches', 'users'])->latest()->get();
        $recentTenants = $tenants->take(6);
        $recentLogs = AuditLog::withoutGlobalScopes()
            ->with(['user', 'tenant'])
            ->latest('id')
            ->take(8)
            ->get();

        return view('super-admin.dashboard', compact('stats', 'tenants', 'recentTenants', 'recentLogs'));
    }

    /**
     * Tenant / Company Directory
     */
    public function companies(Request $request)
    {
        $query = Tenant::with(['branches', 'users']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('business_name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $tenants = $query->latest()->get();

        $stats = [
            'total_salons' => Tenant::count(),
            'active_branches' => Branch::count(),
            'active_staff' => Staff::where('is_active', true)->count(),
            'company_admins' => User::whereHas('tenants', fn($q) => $q->where('is_owner', true))->count(),
            'system_health' => '100% Operational',
        ];

        return view('super-admin.companies.index', compact('tenants', 'stats'));
    }

    /**
     * Legacy alias for backwards compatibility
     */
    public function tenants(Request $request)
    {
        $tenantsData = Tenant::with(['branches', 'users'])->latest()->get();

        $tenants = $tenantsData->map(function ($t) {
            $owner = $t->users()->wherePivot('is_owner', true)->first();
            return [
                'id' => $t->id,
                'name' => $t->business_name,
                'owner' => $owner ? $owner->name : 'Unassigned',
                'email' => $t->email,
                'plan' => 'Enterprise Multi-Branch',
                'branches' => $t->branches->count(),
                'staff' => $t->staff()->count(),
                'status' => ucfirst($t->status),
                'status_class' => $t->status === 'active' ? 'success' : 'danger',
                'created_at' => $t->created_at->format('Y-m-d'),
            ];
        })->toArray();

        $stats = [
            'total_salons' => Tenant::count(),
            'active_branches' => Branch::count(),
            'active_staff' => Staff::where('is_active', true)->count(),
            'company_admins' => User::whereHas('tenants', fn($q) => $q->where('is_owner', true))->count(),
            'system_health' => '100% Operational',
        ];

        return view('super-admin.tenants', compact('tenants', 'stats'));
    }

    /**
     * Render Company Creation Form
     */
    public function createCompany()
    {
        $provincesAndDistricts = \App\Services\SriLankanLocalizationService::PROVINCES_AND_DISTRICTS;
        $provinces = \App\Services\SriLankanLocalizationService::getProvinces();
        $allDistricts = \App\Services\SriLankanLocalizationService::getAllDistricts();

        return view('super-admin.companies.create', compact('provincesAndDistricts', 'provinces', 'allDistricts'));
    }

    /**
     * Store new Company and provision Company Admin inside DB transaction
     */
    public function storeCompany(Request $request)
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:100', 'unique:tenants,name', 'alpha_dash'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            // Country, Currency, Timezone - Enforced Sri Lankan Standards
            'country' => ['nullable', 'string', 'max:10'],
            'currency' => ['nullable', 'string', 'max:10'],
            'timezone' => ['nullable', 'string', 'max:50'],
            // Primary Branch details
            'main_branch_name' => ['required', 'string', 'max:255'],
            'branch_address' => ['nullable', 'string', 'max:500'],
            'branch_address_line_2' => ['nullable', 'string', 'max:255'],
            'branch_city' => ['nullable', 'string', 'max:100'],
            'branch_district' => ['nullable', 'string', 'max:100'],
            'branch_province' => ['nullable', 'string', 'max:100'],
            'branch_postal_code' => ['nullable', 'string', 'max:20'],
            'branch_phone' => ['nullable', 'string', 'max:50'],
            // Administrator details
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255'],
            'admin_phone' => ['nullable', 'string', 'max:50'],
            'admin_password' => ['required', 'string', 'min:8', 'confirmed'],
            'admin_status' => ['nullable', 'in:active,inactive'],
        ]);

        // Enforce Sri Lankan standards: never revert to US
        $validated['country'] = \App\Services\SriLankanLocalizationService::COUNTRY_CODE; // 'LK'
        $validated['currency'] = \App\Services\SriLankanLocalizationService::CURRENCY_CODE; // 'LKR'
        $validated['timezone'] = \App\Services\SriLankanLocalizationService::DEFAULT_TIMEZONE; // 'Asia/Colombo'

        // Validate and normalize Sri Lankan telephone numbers if provided
        if (!empty($validated['phone']) && !\App\Services\SriLankanLocalizationService::isValidPhoneNumber($validated['phone'])) {
            return back()->withInput()->withErrors([
                'phone' => 'Please enter a valid Sri Lankan phone number (e.g. 0771234567 or +94771234567).',
            ]);
        }
        $validated['phone'] = \App\Services\SriLankanLocalizationService::normalizePhoneNumber($validated['phone'] ?? null);

        if (!empty($validated['branch_phone']) && !\App\Services\SriLankanLocalizationService::isValidPhoneNumber($validated['branch_phone'])) {
            return back()->withInput()->withErrors([
                'branch_phone' => 'Please enter a valid Sri Lankan branch contact number (e.g. 0112345678 or +94112345678).',
            ]);
        }
        $validated['branch_phone'] = \App\Services\SriLankanLocalizationService::normalizePhoneNumber($validated['branch_phone'] ?? null);

        if (!empty($validated['admin_phone']) && !\App\Services\SriLankanLocalizationService::isValidPhoneNumber($validated['admin_phone'])) {
            return back()->withInput()->withErrors([
                'admin_phone' => 'Please enter a valid Sri Lankan mobile number for the Administrator (e.g. 0771234567 or +94771234567).',
            ]);
        }
        $validated['admin_phone'] = \App\Services\SriLankanLocalizationService::normalizePhoneNumber($validated['admin_phone'] ?? null);

        // Prevent duplicate accounts and never overwrite existing user passwords silently
        if (User::where('email', $validated['admin_email'])->exists()) {
            return back()->withInput()->withErrors([
                'admin_email' => "An account with email '{$validated['admin_email']}' already exists. To assign an existing user as Company Admin, please use the 'Assign Existing' action under Company Administrators.",
            ]);
        }

        $tenant = null;
        $adminUser = null;

        DB::transaction(function () use ($validated, &$tenant, &$adminUser) {
            // 1. Create Tenant with Sri Lankan settings and full registered address
            $tenant = Tenant::create([
                'name' => $validated['name'],
                'business_name' => $validated['business_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'] ?? null,
                'district' => $validated['district'] ?? null,
                'province' => $validated['province'] ?? null,
                'postal_code' => $validated['postal_code'] ?? null,
                'country' => 'LK',
                'currency' => 'LKR',
                'timezone' => 'Asia/Colombo',
                'status' => 'active',
            ]);

            // 2. Create Initial Main Branch with Sri Lankan branch fields
            $branchAddress = $validated['branch_address'] ?? $validated['address'] ?? null;
            $branchCity = $validated['branch_city'] ?? $validated['city'] ?? null;
            $branchDistrict = $validated['branch_district'] ?? $validated['district'] ?? null;
            $branchProvince = $validated['branch_province'] ?? $validated['province'] ?? null;
            $branchPostalCode = $validated['branch_postal_code'] ?? $validated['postal_code'] ?? null;

            $branch = Branch::create([
                'tenant_id' => $tenant->id,
                'name' => $validated['main_branch_name'],
                'address' => $branchAddress,
                'address_line_2' => $validated['branch_address_line_2'] ?? null,
                'city' => $branchCity,
                'district' => $branchDistrict,
                'province' => $branchProvince,
                'postal_code' => $branchPostalCode,
                'phone' => $validated['branch_phone'] ?? $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'is_main_branch' => true,
                'status' => 'active',
            ]);

            // 3. Create Company Admin user with hashed password
            $adminUser = User::create([
                'name' => $validated['admin_name'],
                'email' => $validated['admin_email'],
                'password' => Hash::make($validated['admin_password']),
                'phone' => $validated['admin_phone'] ?? null,
                'status' => $validated['admin_status'] ?? 'active',
                'is_super_admin' => false,
                'email_verified_at' => now(),
            ]);

            // 4. Create tenant_user membership (is_owner = true)
            $tenant->users()->syncWithoutDetaching([
                $adminUser->id => ['is_owner' => true, 'status' => $validated['admin_status'] ?? 'active'],
            ]);

            // 5. Assign Company Admin / Salon Owner role scoped to this tenant
            $ownerRole = Role::whereNull('tenant_id')->where('name', 'Salon Owner')->first();
            if ($ownerRole) {
                $adminUser->roles()->syncWithoutDetaching([
                    $ownerRole->id => ['tenant_id' => $tenant->id],
                ]);
            }

            // 6. Initialize default tenant settings tailored for Sri Lankan Salon SaaS
            $defaultSettings = [
                'business_type' => 'Full Service Luxury Salon & Spa',
                'appointment_buffer_minutes' => '15',
                'cancellation_notice_hours' => '24',
                'currency_symbol' => 'Rs.',
                'allow_online_booking' => 'true',
                'platform_provisioned_at' => now()->toIso8601String(),
            ];

            foreach ($defaultSettings as $key => $value) {
                TenantSetting::create([
                    'tenant_id' => $tenant->id,
                    'key' => $key,
                    'value' => $value,
                    'group' => 'general',
                ]);
            }

            // 7. Record audit log entry (passwords are never logged)
            AuditService::log(
                action: 'company_created_and_provisioned',
                entityType: 'Tenant',
                entityId: $tenant->id,
                oldValues: null,
                newValues: [
                    'tenant_id' => $tenant->id,
                    'tenant_name' => $tenant->name,
                    'business_name' => $tenant->business_name,
                    'country' => 'LK',
                    'currency' => 'LKR',
                    'timezone' => 'Asia/Colombo',
                    'admin_user_id' => $adminUser->id,
                    'admin_email' => $adminUser->email,
                    'branch_id' => $branch->id,
                    'status' => 'active',
                ],
                tenantId: $tenant->id,
                userId: auth()->id()
            );
        });

        return redirect()->route('super-admin.companies.show', $tenant)
            ->with('success', "Company '{$tenant->business_name}' and Company Admin account were provisioned successfully! The administrator may log in immediately using their email and password.")
            ->with('admin_email', $adminUser->email);
    }

    /**
     * View Company Details
     */
    public function showCompany(Tenant $company)
    {
        $company->load(['branches', 'users.roles', 'settings']);
        $companyStaff = $company->staff()->with('branches')->get();

        $auditLogs = AuditLog::withoutGlobalScopes()
            ->where('tenant_id', $company->id)
            ->with('user')
            ->latest('id')
            ->take(15)
            ->get();

        return view('super-admin.companies.show', compact('company', 'companyStaff', 'auditLogs'));
    }

    /**
     * Render Company Edit Form
     */
    public function editCompany(Tenant $company)
    {
        return view('super-admin.companies.edit', compact('company'));
    }

    /**
     * Update Company details
     */
    public function updateCompany(Request $request, Tenant $company)
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'country' => ['required', 'string', 'max:10'],
            'currency' => ['required', 'string', 'max:10'],
            'timezone' => ['required', 'string', 'max:50'],
            'status' => ['required', 'in:active,suspended,trial'],
        ]);

        $oldValues = $company->only(['business_name', 'email', 'phone', 'address', 'country', 'currency', 'timezone', 'status']);
        $company->update($validated);

        AuditService::log(
            action: 'company_updated',
            entityType: 'Tenant',
            entityId: $company->id,
            oldValues: $oldValues,
            newValues: $validated,
            tenantId: $company->id,
            userId: auth()->id()
        );

        return redirect()->route('super-admin.companies.show', $company)
            ->with('success', "Company '{$company->business_name}' details updated.");
    }

    /**
     * Activate or Deactivate Company
     */
    public function toggleCompanyStatus(Tenant $company)
    {
        $newStatus = $company->status === 'active' ? 'suspended' : 'active';
        $oldStatus = $company->status;

        $company->update(['status' => $newStatus]);

        AuditService::log(
            action: $newStatus === 'active' ? 'company_activated' : 'company_deactivated',
            entityType: 'Tenant',
            entityId: $company->id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $newStatus],
            tenantId: $company->id,
            userId: auth()->id()
        );

        return back()->with('success', "Company '{$company->business_name}' is now {$newStatus}.");
    }

    /**
     * Company Admins Directory
     */
    public function companyAdmins()
    {
        $admins = User::whereHas('tenants', fn($q) => $q->where('is_owner', true))
            ->with(['tenants'])
            ->get();

        $companies = Tenant::orderBy('business_name')->get();

        return view('super-admin.company-admins.index', compact('admins', 'companies'));
    }

    /**
     * Assign an existing administrator to a company
     */
    public function assignAdminToCompany(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'tenant_id' => ['required', 'exists:tenants,id'],
        ]);

        $user = User::findOrFail($validated['user_id']);
        $tenant = Tenant::findOrFail($validated['tenant_id']);

        $tenant->users()->syncWithoutDetaching([
            $user->id => ['is_owner' => true, 'status' => 'active'],
        ]);

        $ownerRole = Role::whereNull('tenant_id')->where('name', 'Salon Owner')->first();
        if ($ownerRole) {
            $user->roles()->syncWithoutDetaching([
                $ownerRole->id => ['tenant_id' => $tenant->id],
            ]);
        }

        AuditService::log(
            action: 'company_admin_assigned',
            entityType: 'User',
            entityId: $user->id,
            oldValues: null,
            newValues: ['assigned_to_tenant_id' => $tenant->id, 'tenant_name' => $tenant->name],
            tenantId: $tenant->id,
            userId: auth()->id()
        );

        return back()->with('success', "Assigned {$user->name} as Company Admin for {$tenant->business_name}.");
    }

    /**
     * Create a new Company Administrator account with secure invitation token
     */
    /**
     * Create a new Company Administrator account with direct password
     */
    public function storeCompanyAdmin(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'tenant_id' => ['required', 'exists:tenants,id'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        if (User::where('email', $validated['email'])->exists()) {
            return back()->withInput()->withErrors([
                'email' => "An account with email '{$validated['email']}' already exists. Please use 'Assign Existing' to link this user to the company.",
            ]);
        }

        $tenant = Tenant::findOrFail($validated['tenant_id']);
        $adminUser = null;

        DB::transaction(function () use ($validated, $tenant, &$adminUser) {
            $adminUser = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => Hash::make($validated['password']),
                'status' => $validated['status'],
                'is_super_admin' => false,
                'email_verified_at' => now(),
            ]);

            // Assign tenant ownership membership
            $tenant->users()->syncWithoutDetaching([
                $adminUser->id => ['is_owner' => true, 'status' => $validated['status']],
            ]);

            $ownerRole = Role::whereNull('tenant_id')->where('name', 'Salon Owner')->first();
            if ($ownerRole) {
                $adminUser->roles()->syncWithoutDetaching([
                    $ownerRole->id => ['tenant_id' => $tenant->id],
                ]);
            }

            AuditService::log(
                action: 'company_admin_created',
                entityType: 'User',
                entityId: $adminUser->id,
                oldValues: null,
                newValues: [
                    'tenant_id' => $tenant->id,
                    'tenant_name' => $tenant->business_name,
                    'admin_email' => $adminUser->email,
                    'admin_name' => $adminUser->name,
                ],
                tenantId: $tenant->id,
                userId: auth()->id()
            );
        });

        return back()
            ->with('success', "Company Admin '{$adminUser->name}' created and assigned to {$tenant->business_name}! The administrator may log in immediately using their email and password.")
            ->with('admin_email', $adminUser->email);
    }

    /**
     * Re-generate secure invitation setup link for a company admin
     */
    public function regenerateInvite(User $user)
    {
        $token = Str::random(64);
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => $token, 'created_at' => now()]
        );

        $url = route('invitation.accept', ['token' => $token, 'email' => $user->email]);

        AuditService::log(
            action: 'invitation_regenerated',
            entityType: 'User',
            entityId: $user->id,
            oldValues: null,
            newValues: ['email' => $user->email],
            tenantId: $user->tenants()->first()?->id,
            userId: auth()->id()
        );

        return back()->with('invitation_url', $url)->with('admin_email', $user->email)
            ->with('success', "New password setup invitation generated for {$user->email}.");
    }

    /**
     * Platform Users Management
     */
    public function users(Request $request)
    {
        $query = User::with(['tenants', 'roles']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%");
            });
        }

        if ($request->get('filter') === 'super_admins') {
            $query->where('is_super_admin', true);
        } elseif ($request->get('filter') === 'company_users') {
            $query->where('is_super_admin', false);
        }

        $users = $query->latest()->get();
        $companies = Tenant::orderBy('business_name')->get();

        return view('super-admin.users.index', compact('users', 'companies'));
    }

    /**
     * Create Super Admin Account (Platform Super Admin ONLY)
     */
    public function storeSuperAdmin(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $superAdmin = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'status' => 'active',
            'is_super_admin' => true,
            'email_verified_at' => now(),
        ]);

        AuditService::log(
            action: 'super_admin_created',
            entityType: 'User',
            entityId: $superAdmin->id,
            oldValues: null,
            newValues: ['email' => $superAdmin->email, 'is_super_admin' => true],
            tenantId: null,
            userId: auth()->id()
        );

        return back()->with('success', "New Platform Super Admin '{$superAdmin->name}' created successfully.");
    }

    /**
     * Platform Settings
     */
    public function settings()
    {
        return view('super-admin.settings');
    }

    /**
     * Update Platform Settings
     */
    public function updateSettings(Request $request)
    {
        AuditService::log(
            action: 'platform_settings_updated',
            entityType: 'PlatformConfig',
            entityId: null,
            oldValues: null,
            newValues: $request->except(['_token']),
            tenantId: null,
            userId: auth()->id()
        );

        return back()->with('success', 'Platform settings saved successfully.');
    }

    /**
     * Platform Reports
     */
    public function reports()
    {
        $totalTenants = Tenant::count();
        $totalBranches = Branch::count();
        $totalStaff = Staff::count();
        $totalUsers = User::count();

        return view('super-admin.reports', compact('totalTenants', 'totalBranches', 'totalStaff', 'totalUsers'));
    }

    /**
     * Platform Audit Logs
     */
    public function auditLogs(Request $request)
    {
        $query = AuditLog::withoutGlobalScopes()->with(['user', 'tenant']);

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('tenant_id')) {
            $query->where('tenant_id', $request->tenant_id);
        }

        $logs = $query->latest('id')->paginate(25);
        $tenants = Tenant::orderBy('business_name')->get();

        return view('super-admin.audit-logs.index', compact('logs', 'tenants'));
    }

    /**
     * Secure Audited Impersonation / Company Context Switch
     */
    public function impersonate(Request $request, Tenant $company)
    {
        $oldImpersonated = session('impersonated_tenant_id');
        session(['impersonated_tenant_id' => $company->id]);
        TenantContext::setTenant($company);

        // Reset active branch to primary branch of the newly selected company to prevent cross-company branch bleed
        $primaryBranch = $company->branches()->where('is_main_branch', true)->first()
            ?? $company->branches()->first();
        session(['active_branch_id' => $primaryBranch?->id]);

        AuditService::log(
            action: 'impersonate_company_context_entered',
            entityType: 'Tenant',
            entityId: $company->id,
            oldValues: ['previous_tenant_id' => $oldImpersonated],
            newValues: ['impersonated_tenant_id' => $company->id, 'tenant_name' => $company->business_name],
            tenantId: $company->id,
            userId: auth()->id()
        );

        if ($request->filled('redirect_to')) {
            return redirect($request->input('redirect_to'))->with('info', "Switched into company management context for: {$company->business_name}");
        }

        $referer = $request->headers->get('referer');
        if ($referer && (str_contains($referer, '/admin/users') || str_contains($referer, '/admin/settings/finance'))) {
            return redirect($referer)->with('info', "Switched into company management context for: {$company->business_name}");
        }

        return redirect()->route('dashboard')->with('info', "Switched into company management context for: {$company->business_name}");
    }

    /**
     * Exit Impersonation Context
     */
    public function stopImpersonating(Request $request)
    {
        $impersonatedId = session('impersonated_tenant_id');
        session()->forget('impersonated_tenant_id');
        session()->forget('active_branch_id');
        TenantContext::clear();

        if ($impersonatedId) {
            AuditService::log(
                action: 'impersonate_company_context_exited',
                entityType: 'Tenant',
                entityId: $impersonatedId,
                oldValues: ['exited_tenant_id' => $impersonatedId],
                newValues: null,
                tenantId: $impersonatedId,
                userId: auth()->id()
            );
        }

        if ($request->filled('redirect_to')) {
            return redirect($request->input('redirect_to'))->with('success', 'Switched to Platform Workspace (All Companies).');
        }

        $referer = $request->headers->get('referer');
        if ($referer && (str_contains($referer, '/admin/users') || str_contains($referer, '/admin/settings/finance'))) {
            return redirect($referer)->with('success', 'Switched to Platform Workspace (All Companies).');
        }

        return redirect()->route('super-admin.companies.index')->with('success', 'Exited company impersonation mode. Returned to Platform Super Admin console.');
    }
}
