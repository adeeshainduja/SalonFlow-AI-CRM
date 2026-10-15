<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Role;
use App\Models\Staff;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Collection;

class UserManagementService
{
    /**
     * Fetch users/memberships structured for the admin/users view.
     *
     * @param int|null $tenantId Null for All Companies mode, or specific Tenant ID.
     * @param array $filters ['search' => string, 'filter_tenant_id' => int, 'role_id' => int, 'status' => string, 'account_type' => string]
     * @return array ['users' => array, 'total_count' => int, 'company_counts' => array]
     */
    public function getUsersForScope(?int $tenantId, array $filters = []): array
    {
        $query = User::query();

        if ($tenantId !== null) {
            // Mode B: Single Company
            $query->whereHas('tenants', function ($q) use ($tenantId) {
                $q->where('tenants.id', $tenantId);
            });
        } else {
            // Mode A: All Companies
            // By default, includes all users with tenant memberships
            // If account_type is 'super_admins', only super admins; if 'all', includes super admins too
            $accountType = $filters['account_type'] ?? 'all';
            if ($accountType === 'super_admins') {
                $query->where('is_super_admin', true);
            } elseif ($accountType === 'company_users') {
                $query->where('is_super_admin', false)->whereHas('tenants');
            } else {
                $query->where(function ($q) {
                    $q->whereHas('tenants')->orWhere('is_super_admin', true);
                });
            }
        }

        if (!empty($filters['search'])) {
            $s = trim($filters['search']);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%");
            });
        }

        $dbUsers = $query->with([
            'tenants' => function ($q) {
                $q->orderBy('business_name');
            },
            'roles' => function ($q) {
                $q->where('roles.status', '!=', 'inactive');
            },
            'staff.branches'
        ])->orderBy('name')->get();

        $rows = [];
        $companyCounts = [];

        foreach ($dbUsers as $u) {
            if ($tenantId !== null) {
                // Single Company Mode
                $tenant = $u->tenants->firstWhere('id', $tenantId);
                if (!$tenant) {
                    continue;
                }

                $tenantRole = $u->roles->first(function ($r) use ($tenantId) {
                    return (int) $r->pivot->tenant_id === (int) $tenantId;
                });

                $roleName = $tenantRole?->display_name ?: $tenantRole?->name;
                if (!$roleName && $u->isOwnerOfTenant($tenantId)) {
                    $roleName = 'Salon Owner';
                }
                if (!$roleName) {
                    $roleName = $u->isSuperAdmin() ? 'Platform Super Admin' : 'Staff';
                }

                $staff = $u->staff->firstWhere('tenant_id', $tenantId);
                $branchName = 'All Branches';
                $branchId = null;
                if ($staff && $staff->branches->isNotEmpty()) {
                    $branchName = $staff->branches->pluck('name')->join(', ');
                    $branchId = $staff->primaryBranch()?->id ?? $staff->branches->first()?->id;
                }

                $status = $tenant->pivot->status ?? $u->status;

                if (!empty($filters['status']) && strtolower($status) !== strtolower($filters['status'])) {
                    continue;
                }

                if (!empty($filters['role_id']) && (int) $tenantRole?->id !== (int) $filters['role_id']) {
                    continue;
                }

                $rows[] = [
                    'id' => $u->id,
                    'tenant_id' => $tenantId,
                    'company_name' => $tenant->business_name,
                    'name' => $u->name,
                    'email' => $u->email,
                    'phone' => $staff?->phone ?: $u->phone ?: '',
                    'role' => $roleName,
                    'role_id' => $tenantRole?->id,
                    'branch' => $branchName,
                    'branch_id' => $branchId,
                    'status' => ucfirst($status),
                    'raw_status' => strtolower($status),
                    'last_active' => 'Active Now',
                    'avatar' => strtoupper(substr($u->name, 0, 2)),
                    'is_owner' => (bool) ($tenant->pivot->is_owner ?? false),
                    'is_super_admin' => $u->isSuperAdmin(),
                ];

                $companyCounts[$tenantId] = ($companyCounts[$tenantId] ?? 0) + 1;
            } else {
                // All Companies Mode: Iterate company memberships
                if ($u->tenants->isNotEmpty()) {
                    foreach ($u->tenants as $tenant) {
                        $tId = $tenant->id;

                        if (!empty($filters['filter_tenant_id']) && (int) $tId !== (int) $filters['filter_tenant_id']) {
                            continue;
                        }

                        $tenantRole = $u->roles->first(function ($r) use ($tId) {
                            return (int) $r->pivot->tenant_id === (int) $tId;
                        });

                        $roleName = $tenantRole?->display_name ?: $tenantRole?->name;
                        if (!$roleName && $u->isOwnerOfTenant($tId)) {
                            $roleName = 'Salon Owner';
                        }
                        if (!$roleName) {
                            $roleName = 'Staff';
                        }

                        $staff = $u->staff->firstWhere('tenant_id', $tId);
                        $branchName = 'All Branches';
                        $branchId = null;
                        if ($staff && $staff->branches->isNotEmpty()) {
                            $branchName = $staff->branches->pluck('name')->join(', ');
                            $branchId = $staff->primaryBranch()?->id ?? $staff->branches->first()?->id;
                        }

                        $status = $tenant->pivot->status ?? $u->status;

                        if (!empty($filters['status']) && strtolower($status) !== strtolower($filters['status'])) {
                            continue;
                        }

                        if (!empty($filters['role_id']) && (int) $tenantRole?->id !== (int) $filters['role_id']) {
                            continue;
                        }

                        $rows[] = [
                            'id' => $u->id,
                            'tenant_id' => $tId,
                            'company_name' => $tenant->business_name,
                            'name' => $u->name,
                            'email' => $u->email,
                            'phone' => $staff?->phone ?: $u->phone ?: '',
                            'role' => $roleName,
                            'role_id' => $tenantRole?->id,
                            'branch' => $branchName,
                            'branch_id' => $branchId,
                            'status' => ucfirst($status),
                            'raw_status' => strtolower($status),
                            'last_active' => 'Active Now',
                            'avatar' => strtoupper(substr($u->name, 0, 2)),
                            'is_owner' => (bool) ($tenant->pivot->is_owner ?? false),
                            'is_super_admin' => $u->isSuperAdmin(),
                        ];

                        $companyCounts[$tId] = ($companyCounts[$tId] ?? 0) + 1;
                    }
                } elseif ($u->isSuperAdmin() && empty($filters['filter_tenant_id'])) {
                    // Global Platform Super Admin account without tenant membership
                    if (!empty($filters['status']) && strtolower($u->status) !== strtolower($filters['status'])) {
                        continue;
                    }

                    if (!empty($filters['role_id'])) {
                        continue;
                    }

                    $rows[] = [
                        'id' => $u->id,
                        'tenant_id' => null,
                        'company_name' => 'Global Platform Scope',
                        'name' => $u->name,
                        'email' => $u->email,
                        'phone' => $u->phone ?: '',
                        'role' => 'Platform Super Admin',
                        'role_id' => null,
                        'branch' => 'All Branches',
                        'branch_id' => null,
                        'status' => ucfirst($u->status),
                        'raw_status' => strtolower($u->status),
                        'last_active' => 'Active Now',
                        'avatar' => strtoupper(substr($u->name, 0, 2)),
                        'is_owner' => false,
                        'is_super_admin' => true,
                    ];
                }
            }
        }

        return [
            'users' => $rows,
            'total_count' => count($rows),
            'company_counts' => $companyCounts,
        ];
    }

    /**
     * Get available roles for a specific tenant or system roles.
     */
    public function getAvailableRoles(?int $tenantId): Collection
    {
        return Role::where(function ($q) use ($tenantId) {
            if ($tenantId !== null) {
                $q->where('tenant_id', $tenantId)->orWhere(fn($sq) => $sq->whereNull('tenant_id')->where('is_system', 1));
            } else {
                $q->whereNull('tenant_id')->where('is_system', 1);
            }
        })
        ->where('status', '!=', 'inactive')
        ->whereNotIn('name', ['super_admin', 'Platform Super Admin'])
        ->orderByRaw("FIELD(name, 'Salon Owner', 'Branch Manager', 'Senior Stylist', 'Receptionist') DESC, id ASC")
        ->get();
    }

    /**
     * Get available branches for a specific tenant.
     */
    public function getAvailableBranches(?int $tenantId): Collection
    {
        if ($tenantId === null) {
            return collect();
        }

        return Branch::where('tenant_id', $tenantId)->where('status', 'active')->orderBy('name')->get();
    }

    /**
     * Prepare companies bundle with roles and branches for fast client-side binding.
     */
    public function getCompaniesBundle(): array
    {
        $tenants = Tenant::where('status', 'active')->orderBy('business_name')->get();
        $bundle = [];

        foreach ($tenants as $t) {
            $roles = $this->getAvailableRoles($t->id)->map(fn($r) => [
                'id' => $r->id,
                'name' => $r->display_name ?: $r->name,
            ])->values()->toArray();

            $branches = $this->getAvailableBranches($t->id)->map(fn($b) => [
                'id' => $b->id,
                'name' => $b->name,
                'is_main' => (bool) $b->is_main_branch,
            ])->values()->toArray();

            $bundle[$t->id] = [
                'id' => $t->id,
                'name' => $t->business_name,
                'slug' => $t->name,
                'roles' => $roles,
                'branches' => $branches,
            ];
        }

        return $bundle;
    }
}
