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
use App\Services\PermissionMatrixService;
use App\Services\TenantContext;
use App\Services\UserManagementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    protected function getContext(Request $request): array
    {
        $user = auth()->user();
        $isSuperAdmin = $user && $user->isSuperAdmin();

        $tenant = TenantContext::getTenant();

        if (!$tenant) {
            $tenantId = session('active_tenant_id') ?? session('impersonated_tenant_id') ?? $request->query('tenant_id');
            if ($tenantId) {
                $tenant = Tenant::find($tenantId);
            }
        }

        if (!$tenant && $user && !$isSuperAdmin) {
            $tenant = $user->tenants()->wherePivot('status', 'active')->first();
            if ($tenant) {
                session(['active_tenant_id' => $tenant->id]);
            }
        }

        // For Super Admin: if no company has been selected/impersonated, provide Platform Workspace context!
        if (!$tenant && $isSuperAdmin) {
            TenantContext::clear();
            return [
                'currentTenant' => [
                    'id' => null,
                    'slug' => 'all-companies',
                    'name' => 'Platform Workspace (All Companies)',
                    'domain' => 'platform.salonflow.io',
                    'currency' => 'Rs.',
                    'currency_code' => 'LKR',
                    'timezone' => 'Asia/Colombo',
                    'phone' => '',
                    'email' => $user->email,
                    'address' => 'Platform-Wide Workspace',
                    'logo' => '/images/logo-alpha.png',
                    'branches_count' => Branch::count(),
                    'status' => 'active',
                    'created_at' => now()->format('Y-m-d'),
                    'is_all_companies' => true,
                ],
                'branches' => [],
                'currentBranch' => [
                    'id' => null,
                    'name' => 'All Branches',
                ],
                'isAllCompanies' => true,
            ];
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
            'currency' => $tenant->currency === 'EUR' ? '€' : ($tenant->currency === 'GBP' ? '£' : ($tenant->currency === 'USD' ? '$' : 'Rs.')),
            'currency_code' => $tenant->currency ?: 'LKR',
            'timezone' => $tenant->timezone ?: 'Asia/Colombo',
            'phone' => $tenant->phone ?? '',
            'email' => $tenant->email,
            'address' => $tenant->address ?? '',
            'logo' => $tenant->logo ?? '/images/logo-alpha.png',
            'branches_count' => 0,
            'status' => $tenant->status,
            'created_at' => $tenant->created_at->format('Y-m-d'),
            'is_all_companies' => false,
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

        return [
            'currentTenant' => $currentTenant,
            'branches' => $branches,
            'currentBranch' => $currentBranch,
            'isAllCompanies' => false,
        ];
    }

    /**
     * Resolve target tenant_id for sensitive user actions.
     */
    protected function resolveTargetTenantId(Request $request, ?User $targetUser = null): int
    {
        $user = auth()->user();
        $ctx = $this->getContext($request);
        $currentTenantId = $ctx['currentTenant']['id'] ?? null;

        if ($currentTenantId !== null) {
            // Mode B: Single Company
            if (!$user->isSuperAdmin() && !$user->belongsToTenant($currentTenantId)) {
                abort(403, 'Unauthorized company access.');
            }
            return (int) $currentTenantId;
        }

        // Mode A: All Companies (Platform Super Admin ONLY)
        if (!$user || !$user->isSuperAdmin()) {
            abort(403, 'Unauthorized platform action.');
        }

        // Explicit tenant_id parameter provided in the request
        if ($request->filled('tenant_id')) {
            $tId = (int) $request->input('tenant_id');
            if (Tenant::where('id', $tId)->exists()) {
                return $tId;
            }
        }

        // Resolve from target user memberships
        if ($targetUser) {
            $tenants = $targetUser->tenants;
            if ($tenants->count() === 1) {
                return (int) $tenants->first()->id;
            }
            if ($tenants->count() > 1 && $request->filled('tenant_id')) {
                $tId = (int) $request->input('tenant_id');
                if ($targetUser->tenants()->where('tenants.id', $tId)->exists()) {
                    return $tId;
                }
            }
            if ($tenants->isNotEmpty()) {
                return (int) $tenants->first()->id;
            }
        }

        abort(422, 'Target company must be specified for this platform-level action.');
    }

    public function users(Request $request, UserManagementService $userManagementService)
    {
        $ctx = $this->getContext($request);
        $isAllCompanies = !empty($ctx['isAllCompanies']) || empty($ctx['currentTenant']['id']);
        $tenantId = $ctx['currentTenant']['id'] ?? null;

        // Security check: Only Platform Super Admin is allowed in All Companies mode
        if ($isAllCompanies && (!auth()->check() || !auth()->user()->isSuperAdmin())) {
            abort(403, 'Unauthorized: Platform Workspace is restricted to Platform Super Administrators.');
        }

        // Filters from request
        $filters = [
            'search' => $request->query('search'),
            'filter_tenant_id' => $request->query('filter_tenant_id'),
            'role_id' => $request->query('role_id'),
            'status' => $request->query('status'),
            'account_type' => $request->query('account_type', 'all'),
        ];

        $result = $userManagementService->getUsersForScope($tenantId, $filters);
        $users = $result['users'];
        $totalCount = $result['total_count'];
        $companyCounts = $result['company_counts'];

        $allCompanies = Tenant::where('status', 'active')->orderBy('business_name')->get();
        $companiesData = $userManagementService->getCompaniesBundle();

        if ($tenantId !== null) {
            PermissionMatrixService::ensureTenantRoles($tenantId);
            $availableRoles = $userManagementService->getAvailableRoles($tenantId);
            $availableBranches = $userManagementService->getAvailableBranches($tenantId);
        } else {
            $availableRoles = $userManagementService->getAvailableRoles(null);
            $availableBranches = collect();
        }

        return view('admin.users', array_merge($ctx, compact(
            'users',
            'isAllCompanies',
            'totalCount',
            'companyCounts',
            'allCompanies',
            'companiesData',
            'availableRoles',
            'availableBranches',
            'filters'
        )));
    }

    /**
     * Store a new company user with direct email and password authentication
     */
    public function storeUser(Request $request)
    {
        $user = auth()->user();
        $ctx = $this->getContext($request);
        $isAllCompanies = !empty($ctx['isAllCompanies']) || empty($ctx['currentTenant']['id']);

        if ($isAllCompanies) {
            if (!$user || !$user->isSuperAdmin()) {
                abort(403, 'Security violation: Only Platform Super Admin can create users in All Companies mode.');
            }
            $tenantId = (int) $request->validate(['tenant_id' => ['required', 'exists:tenants,id']])['tenant_id'];
        } else {
            $tenantId = (int) $ctx['currentTenant']['id'];
            if (!$user->isSuperAdmin() && !$user->belongsToTenant($tenantId)) {
                abort(403, 'Cross-tenant access rejected: You do not have active membership in this company.');
            }
        }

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
            abort(403, 'Security violation: Cannot grant Super Admin privileges.');
        }
        if ($role->tenant_id !== null && (int) $role->tenant_id !== (int) $tenant->id) {
            abort(422, 'Selected role does not belong to the target company.');
        }

        // Validate branch belongs to tenant
        if (!empty($validated['branch_id'])) {
            $branchValid = Branch::where('id', $validated['branch_id'])->where('tenant_id', $tenant->id)->exists();
            if (!$branchValid) {
                abort(422, 'Selected branch does not belong to the target company.');
            }
        }

        // Check if user already exists
        $existingUser = User::where('email', $validated['email'])->first();
        if ($existingUser) {
            // If user already belongs to this tenant, reject duplicate
            if ($existingUser->tenants()->where('tenants.id', $tenant->id)->exists()) {
                return back()->withInput()->withErrors([
                    'email' => "A user with email '{$validated['email']}' already belongs to {$tenant->business_name}.",
                ]);
            }

            // User exists in system for another company: Task 6 architecture supports multi-company membership!
            DB::transaction(function () use ($existingUser, $validated, $tenant, $role) {
                $tenant->users()->syncWithoutDetaching([
                    $existingUser->id => ['is_owner' => false, 'status' => $validated['status']],
                ]);

                $existingUser->roles()->wherePivot('tenant_id', $tenant->id)->detach();
                $existingUser->roles()->attach($role->id, ['tenant_id' => $tenant->id]);

                if (!empty($validated['branch_id'])) {
                    $staff = Staff::firstOrCreate(
                        ['tenant_id' => $tenant->id, 'user_id' => $existingUser->id],
                        [
                            'first_name' => explode(' ', $existingUser->name)[0],
                            'last_name' => explode(' ', $existingUser->name)[1] ?? '',
                            'email' => $existingUser->email,
                            'phone' => $existingUser->phone,
                            'job_title' => $role->display_name ?: $role->name,
                            'is_active' => $validated['status'] === 'active',
                        ]
                    );

                    $staff->branches()->sync([$validated['branch_id'] => ['is_primary' => true]]);
                }

                AuditService::log(
                    action: 'company_user_membership_added',
                    entityType: 'User',
                    entityId: $existingUser->id,
                    oldValues: null,
                    newValues: ['tenant_id' => $tenant->id, 'role_id' => $role->id],
                    tenantId: $tenant->id,
                    userId: auth()->id()
                );
            });

            return back()->with('success', "Existing user '{$existingUser->name}' ({$existingUser->email}) added to {$tenant->business_name} with role {$role->display_name}.");
        }

        // Create new user
        $newUser = null;
        DB::transaction(function () use ($validated, $tenant, $role, &$newUser) {
            $newUser = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($validated['password']),
                'status' => $validated['status'],
                'is_super_admin' => false,
                'email_verified_at' => now(),
            ]);

            // Attach user to tenant with assigned status
            $tenant->users()->syncWithoutDetaching([
                $newUser->id => ['is_owner' => false, 'status' => $validated['status']],
            ]);

            // Assign role scoped to tenant
            $newUser->roles()->attach($role->id, ['tenant_id' => $tenant->id]);

            // If specific branch selected, link staff record
            if (!empty($validated['branch_id'])) {
                $staff = Staff::firstOrCreate(
                    ['tenant_id' => $tenant->id, 'user_id' => $newUser->id],
                    [
                        'first_name' => explode(' ', $newUser->name)[0],
                        'last_name' => explode(' ', $newUser->name)[1] ?? '',
                        'email' => $newUser->email,
                        'phone' => $newUser->phone,
                        'job_title' => $role->display_name ?: $role->name,
                        'is_active' => $validated['status'] === 'active',
                    ]
                );

                $staff->branches()->sync([$validated['branch_id'] => ['is_primary' => true]]);
            }

            AuditService::log(
                action: 'company_user_created',
                entityType: 'User',
                entityId: $newUser->id,
                oldValues: null,
                newValues: [
                    'tenant_id' => $tenant->id,
                    'user_id' => $newUser->id,
                    'email' => $newUser->email,
                    'role_id' => $role->id,
                    'branch_id' => $validated['branch_id'] ?? null,
                    'status' => $validated['status'],
                ],
                tenantId: $tenant->id,
                userId: auth()->id()
            );
        });

        return back()->with('success', "User '{$newUser->name}' created successfully for {$tenant->business_name}!");
    }

    /**
     * Authorized password reset for company user
     */
    public function resetUserPassword(Request $request, User $user)
    {
        $tenantId = $this->resolveTargetTenantId($request, $user);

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
        $tenantId = $this->resolveTargetTenantId($request, $user);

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

        $role = Role::findOrFail($validated['role_id']);
        if ($role->tenant_id !== null && (int) $role->tenant_id !== (int) $tenantId) {
            abort(422, 'Selected role does not belong to this company.');
        }

        if (!empty($validated['branch_id'])) {
            $branchValid = Branch::where('id', $validated['branch_id'])->where('tenant_id', $tenantId)->exists();
            if (!$branchValid) {
                abort(422, 'Selected branch does not belong to this company.');
            }
        }

        DB::transaction(function () use ($user, $validated, $tenantId, $role) {
            $user->update([
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?? $user->phone,
            ]);

            // Update membership status
            $user->tenants()->updateExistingPivot($tenantId, [
                'status' => $validated['status'],
            ]);

            // If user only has this single tenant membership, sync user status
            if ($user->tenants()->count() <= 1) {
                $user->update(['status' => $validated['status']]);
            }

            // Scoped role assignment: only update the role for this tenant_id!
            $user->roles()->wherePivot('tenant_id', $tenantId)->detach();
            $user->roles()->attach($role->id, ['tenant_id' => $tenantId]);

            // Scoped branch assignment
            $staff = Staff::firstOrCreate(
                ['tenant_id' => $tenantId, 'user_id' => $user->id],
                [
                    'first_name' => explode(' ', $user->name)[0],
                    'last_name' => explode(' ', $user->name)[1] ?? '',
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'job_title' => $role->display_name ?: $role->name,
                    'is_active' => $validated['status'] === 'active',
                ]
            );

            if (!empty($validated['branch_id'])) {
                $staff->branches()->sync([$validated['branch_id'] => ['is_primary' => true]]);
            } else {
                $staff->branches()->detach();
            }

            AuditService::log(
                action: 'company_user_updated',
                entityType: 'User',
                entityId: $user->id,
                oldValues: null,
                newValues: [
                    'user_id' => $user->id,
                    'tenant_id' => $tenantId,
                    'role_id' => $role->id,
                    'branch_id' => $validated['branch_id'] ?? null,
                    'status' => $validated['status'],
                ],
                tenantId: $tenantId,
                userId: auth()->id()
            );
        });

        return back()->with('success', "User '{$user->name}' updated successfully.");
    }

    public function destroyUser(Request $request, User $user)
    {
        $tenantId = $this->resolveTargetTenantId($request, $user);

        if (!$user->tenants()->where('tenants.id', $tenantId)->exists()) {
            abort(403, 'User does not belong to this company.');
        }

        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot remove your own company membership.');
        }

        if ($user->isSuperAdmin() && !auth()->user()->isSuperAdmin()) {
            abort(403, 'Cannot modify Super Admin accounts.');
        }

        if ($user->isOwnerOfTenant($tenantId)) {
            $ownerCount = User::whereHas('tenants', fn($q) => $q->where('tenants.id', $tenantId)->wherePivot('is_owner', true)->wherePivot('status', 'active'))->count();
            if ($ownerCount <= 1) {
                return back()->with('error', 'Cannot remove the sole active Salon Owner of this company.');
            }
        }

        DB::transaction(function () use ($user, $tenantId) {
            $user->tenants()->detach($tenantId);
            $user->roles()->wherePivot('tenant_id', $tenantId)->detach();

            /** @var Staff|null $staff */
            $staff = Staff::where('user_id', $user->id)->where('tenant_id', $tenantId)->first();
            if ($staff) {
                $staff->branches()->detach();
                $staff->delete();
            }

            AuditService::log(
                action: 'company_user_removed',
                entityType: 'User',
                entityId: $user->id,
                oldValues: ['tenant_id' => $tenantId],
                newValues: null,
                tenantId: $tenantId,
                userId: auth()->id()
            );
        });

        return back()->with('success', "User '{$user->name}' membership removed from this company successfully.");
    }

    public function toggleUserStatus(Request $request, User $user)
    {
        $tenantId = $this->resolveTargetTenantId($request, $user);

        if (!$user->tenants()->where('tenants.id', $tenantId)->exists()) {
            abort(403, 'User does not belong to this company.');
        }

        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        if ($user->isSuperAdmin() && !auth()->user()->isSuperAdmin()) {
            abort(403, 'Cannot modify Super Admin accounts.');
        }

        $tenantPivot = $user->tenants()->where('tenants.id', $tenantId)->first()?->pivot;
        $currentStatus = $tenantPivot?->status ?? $user->status;

        if ($user->isOwnerOfTenant($tenantId) && $currentStatus === 'active') {
            $ownerCount = User::whereHas('tenants', fn($q) => $q->where('tenants.id', $tenantId)->wherePivot('is_owner', true)->wherePivot('status', 'active'))->count();
            if ($ownerCount <= 1) {
                return back()->with('error', 'Cannot deactivate the sole remaining Salon Owner for this company.');
            }
        }

        $newStatus = $currentStatus === 'active' ? 'inactive' : 'active';

        $user->tenants()->updateExistingPivot($tenantId, ['status' => $newStatus]);
        if ($user->tenants()->count() <= 1) {
            $user->update(['status' => $newStatus]);
        }

        AuditService::log(
            action: $newStatus === 'active' ? 'user_activated' : 'user_deactivated',
            entityType: 'User',
            entityId: $user->id,
            oldValues: ['status' => $currentStatus],
            newValues: ['status' => $newStatus],
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "User '{$user->name}' membership is now {$newStatus}.");
    }

    public function roles(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $user = auth()->user();

        // Security check: Only authorized users can view roles
        if (!$user->isSuperAdmin() && !$user->isCompanyAdmin($tenantId)) {
            if (!$user->hasPermission('admin_roles.view', $tenantId) && !$user->hasPermission('roles.view', $tenantId)) {
                abort(403, 'Access denied: Your assigned company role does not grant permission to view roles & permissions.');
            }
        }

        $canManageRoles = $user->isSuperAdmin()
            || $user->isCompanyAdmin($tenantId)
            || $user->hasPermission('admin_roles.edit', $tenantId)
            || $user->hasPermission('roles.manage', $tenantId)
            || $user->hasPermission('roles.edit', $tenantId);

        $canCreateRoles = $user->isSuperAdmin()
            || $user->isCompanyAdmin($tenantId)
            || $user->hasPermission('admin_roles.create', $tenantId)
            || $user->hasPermission('roles.create', $tenantId);

        $canDeleteRoles = $user->isSuperAdmin()
            || $user->isCompanyAdmin($tenantId)
            || $user->hasPermission('admin_roles.delete', $tenantId)
            || $user->hasPermission('roles.delete', $tenantId);

        // Ensure the company has its default role templates
        PermissionMatrixService::ensureTenantRoles($tenantId);

        $dbRoles = Role::where('tenant_id', $tenantId)
            ->with(['permissions', 'branch'])
            ->withCount(['users' => function ($q) use ($tenantId) {
                $q->where('role_user.tenant_id', $tenantId);
            }])
            ->orderByRaw("FIELD(name, 'Salon Owner', 'Branch Manager', 'Senior Stylist', 'Receptionist') DESC, id ASC")
            ->get();

        $roles = $dbRoles->map(function (Role $r) {
            return [
                'id' => $r->id,
                'name' => $r->display_name ?: $r->name,
                'slug' => $r->name,
                'users_count' => $r->users_count,
                'description' => $r->description ?? 'Custom company role.',
                'is_system' => (bool) $r->is_system,
                'status' => $r->status ?: 'active',
                'branch_id' => $r->branch_id,
                'branch_name' => $r->branch?->name,
                'tenant_id' => $r->tenant_id,
                'permissions' => $r->permissions->pluck('name')->toArray(),
            ];
        })->toArray();

        // Selected role for fine-grained matrix editing
        $selectedRoleId = (int) ($request->query('role_id') ?? ($roles[0]['id'] ?? 0));
        $activeRoleModel = $dbRoles->firstWhere('id', $selectedRoleId) ?? $dbRoles->first();

        $activeRole = $activeRoleModel ? [
            'id' => $activeRoleModel->id,
            'name' => $activeRoleModel->display_name ?: $activeRoleModel->name,
            'slug' => $activeRoleModel->name,
            'users_count' => $activeRoleModel->users_count,
            'description' => $activeRoleModel->description,
            'is_system' => (bool) $activeRoleModel->is_system,
            'status' => $activeRoleModel->status ?: 'active',
            'branch_id' => $activeRoleModel->branch_id,
            'branch_name' => $activeRoleModel->branch?->name,
            'tenant_id' => $activeRoleModel->tenant_id,
            'permissions' => $activeRoleModel->permissions->pluck('name')->toArray(),
        ] : null;

        $matrix = PermissionMatrixService::getMatrix();
        $availableBranches = Branch::where('tenant_id', $tenantId)->get();

        return view('admin.roles', array_merge($ctx, compact(
            'roles',
            'activeRole',
            'matrix',
            'availableBranches',
            'canManageRoles',
            'canCreateRoles',
            'canDeleteRoles'
        )));
    }

    /**
     * Create custom role for this tenant
     */
    public function storeRole(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $user = auth()->user();

        if (!$user->isSuperAdmin() && !$user->isCompanyAdmin($tenantId) && !$user->hasPermission('admin_roles.create', $tenantId) && !$user->hasPermission('roles.create', $tenantId)) {
            abort(403, 'Access denied: Your assigned company role does not grant permission to create roles.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:active,inactive'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string'],
        ]);

        // Duplicate name validation within tenant
        $exists = Role::where('tenant_id', $tenantId)
            ->where(function ($q) use ($validated) {
                $q->where('name', $validated['name'])
                    ->orWhere('display_name', $validated['name']);
            })->exists();

        if ($exists) {
            return back()->withInput()->withErrors(['name' => "A role with the name '{$validated['name']}' already exists in your company."]);
        }

        $role = Role::create([
            'tenant_id' => $tenantId,
            'name' => Str::slug($validated['name']),
            'display_name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_system' => false,
            'status' => $validated['status'],
            'branch_id' => $validated['branch_id'] ?? null,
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
                'display_name' => $role->display_name,
                'tenant_id' => $tenantId,
                'status' => $role->status,
                'permissions_count' => count($validated['permissions'] ?? []),
            ],
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return redirect()->route('admin.roles', ['role_id' => $role->id])
            ->with('success', "Role '{$role->display_name}' created successfully!");
    }

    /**
     * Update an existing role
     */
    public function updateRole(Request $request, Role $role)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $user = auth()->user();

        if (!$user->isSuperAdmin() && !$user->isCompanyAdmin($tenantId) && !$user->hasPermission('admin_roles.edit', $tenantId) && !$user->hasPermission('roles.manage', $tenantId) && !$user->hasPermission('roles.edit', $tenantId)) {
            abort(403, 'Access denied: Your assigned company role does not grant permission to modify roles.');
        }

        if ($role->tenant_id != $tenantId) {
            abort(403, 'Cross-tenant violation: Cannot modify roles from another company.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:active,inactive'],
            'branch_id' => ['nullable', 'exists:branches,id'],
        ]);

        $displayName = $role->is_system ? $role->display_name : $validated['name'];
        $roleName = $role->is_system ? $role->name : Str::slug($validated['name']);

        // Protect primary Salon Owner from deactivation
        $status = ($role->is_system && $role->name === 'Salon Owner') ? 'active' : $validated['status'];

        $role->update([
            'display_name' => $displayName,
            'name' => $roleName,
            'description' => $validated['description'] ?? $role->description,
            'status' => $status,
            'branch_id' => $validated['branch_id'] ?? null,
        ]);

        AuditService::log(
            action: 'role_updated',
            entityType: 'Role',
            entityId: $role->id,
            oldValues: null,
            newValues: ['display_name' => $role->display_name, 'status' => $role->status],
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return redirect()->route('admin.roles', ['role_id' => $role->id])
            ->with('success', "Role '{$role->display_name}' updated successfully.");
    }

    /**
     * Save fine-grained permissions for a role
     */
    public function updateRolePermissions(Request $request, Role $role)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $user = auth()->user();

        if (!$user->isSuperAdmin() && !$user->isCompanyAdmin($tenantId) && !$user->hasPermission('admin_roles.edit', $tenantId) && !$user->hasPermission('roles.manage', $tenantId) && !$user->hasPermission('roles.edit', $tenantId)) {
            abort(403, 'Access denied: Your assigned company role does not grant permission to modify role permissions.');
        }

        if ($role->tenant_id != $tenantId) {
            abort(403, 'Cross-tenant violation: Cannot modify permissions for another company.');
        }

        $permissions = $request->input('permissions', []);
        $permIds = Permission::whereIn('name', $permissions)->pluck('id');

        $role->permissions()->sync($permIds);

        AuditService::log(
            action: 'role_permissions_updated',
            entityType: 'Role',
            entityId: $role->id,
            oldValues: null,
            newValues: [
                'role_id' => $role->id,
                'role_name' => $role->display_name,
                'permissions_count' => count($permissions),
            ],
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return redirect()->route('admin.roles', ['role_id' => $role->id])
            ->with('success', "Permissions for '{$role->display_name}' updated successfully! Effective access has refreshed.");
    }

    /**
     * Duplicate a role with its full permission set
     */
    public function duplicateRole(Request $request, Role $role)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $user = auth()->user();

        if (!$user->isSuperAdmin() && !$user->isCompanyAdmin($tenantId) && !$user->hasPermission('admin_roles.create', $tenantId) && !$user->hasPermission('roles.create', $tenantId)) {
            abort(403, 'Access denied: Your assigned company role does not grant permission to create/duplicate roles.');
        }

        if ($role->tenant_id != $tenantId && $role->tenant_id !== null) {
            abort(403, 'Cross-tenant violation.');
        }

        $baseName = 'Copy of ' . ($role->display_name ?: $role->name);
        $newName = $baseName;
        $counter = 1;
        while (Role::where('tenant_id', $tenantId)->where('display_name', $newName)->exists()) {
            $counter++;
            $newName = "{$baseName} ({$counter})";
        }

        $newRole = Role::create([
            'tenant_id' => $tenantId,
            'name' => Str::slug($newName),
            'display_name' => $newName,
            'description' => $role->description ? "Duplicate of {$role->display_name}. " . $role->description : "Duplicate of {$role->display_name}",
            'is_system' => false,
            'status' => 'active',
            'branch_id' => $role->branch_id,
        ]);

        $newRole->permissions()->sync($role->permissions->pluck('id'));

        AuditService::log(
            action: 'role_duplicated',
            entityType: 'Role',
            entityId: $newRole->id,
            oldValues: ['source_role_id' => $role->id],
            newValues: ['new_role_id' => $newRole->id, 'name' => $newRole->display_name],
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return redirect()->route('admin.roles', ['role_id' => $newRole->id])
            ->with('success', "Role successfully duplicated as '{$newRole->display_name}'.");
    }

    /**
     * Toggle role activation status
     */
    public function toggleRoleStatus(Request $request, Role $role)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $user = auth()->user();

        if (!$user->isSuperAdmin() && !$user->isCompanyAdmin($tenantId) && !$user->hasPermission('admin_roles.edit', $tenantId) && !$user->hasPermission('roles.manage', $tenantId) && !$user->hasPermission('roles.edit', $tenantId)) {
            abort(403, 'Access denied: Your assigned company role does not grant permission to modify role status.');
        }

        if ($role->tenant_id != $tenantId) {
            abort(403, 'Cross-tenant violation.');
        }

        if ($role->is_system && ($role->name === 'Salon Owner' || $role->name === 'super_admin')) {
            return back()->with('error', 'Protected ownership role cannot be deactivated.');
        }

        $newStatus = $role->status === 'active' ? 'inactive' : 'active';
        $role->update(['status' => $newStatus]);

        AuditService::log(
            action: $newStatus === 'active' ? 'role_activated' : 'role_deactivated',
            entityType: 'Role',
            entityId: $role->id,
            oldValues: ['status' => $role->status],
            newValues: ['status' => $newStatus],
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Role '{$role->display_name}' is now {$newStatus}.");
    }

    /**
     * Delete eligible custom role
     */
    public function destroyRole(Request $request, Role $role)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $user = auth()->user();

        if (!$user->isSuperAdmin() && !$user->isCompanyAdmin($tenantId) && !$user->hasPermission('admin_roles.delete', $tenantId) && !$user->hasPermission('roles.delete', $tenantId)) {
            abort(403, 'Access denied: Your assigned company role does not grant permission to delete roles.');
        }

        if ($role->tenant_id != $tenantId) {
            abort(403, 'Cross-tenant violation: Cannot delete roles from another company.');
        }

        if ($role->is_system) {
            return back()->with('error', 'Protected system role templates cannot be deleted.');
        }

        if ($role->name === 'Salon Owner' || $role->name === 'super_admin' || $role->name === 'Platform Super Admin') {
            return back()->with('error', 'Critical platform/ownership roles cannot be deleted.');
        }

        $affectedUsersCount = $role->users()->wherePivot('tenant_id', $tenantId)->count();
        if ($affectedUsersCount > 0) {
            return back()->with('error', "Cannot delete role '{$role->display_name}': It currently has {$affectedUsersCount} active assigned user(s). Please reassign or deactivate those users under Administration → Users before deleting this role.");
        }

        $roleName = $role->display_name;
        $role->permissions()->detach();
        $role->delete();

        AuditService::log(
            action: 'role_deleted',
            entityType: 'Role',
            entityId: $role->id,
            oldValues: ['name' => $roleName],
            newValues: null,
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return redirect()->route('admin.roles')
            ->with('success', "Custom role '{$roleName}' deleted successfully.");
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
