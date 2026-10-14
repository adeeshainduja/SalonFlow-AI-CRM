<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * App\Models\User
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property string|null $phone
 * @property string $status
 * @property bool $is_super_admin
 * @property bool $must_change_password
 * @property \Carbon\Carbon|null $email_verified_at
 * @property string|null $remember_token
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 *
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Tenant> $tenants
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Role> $roles
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Staff> $staff
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'status',
        'is_super_admin',
        'must_change_password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'tenant_user')
            ->withPivot(['is_owner', 'status'])
            ->withTimestamps();
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user')
            ->withPivot(['tenant_id'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<Staff, $this>
     */
    public function staff(): HasMany
    {
        return $this->hasMany(Staff::class);
    }

    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin;
    }

    public function belongsToTenant(int $tenantId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->tenants()->where('tenants.id', $tenantId)->wherePivot('status', 'active')->exists();
    }

    public function getEffectiveRole(?int $tenantId = null): string
    {
        if ($this->isSuperAdmin()) {
            return 'Super Admin';
        }

        $tId = $tenantId ?? \App\Services\TenantContext::getTenantId();
        if ($tId) {
            $role = $this->roles()
                ->where('role_user.tenant_id', $tId)
                ->where('roles.status', '!=', 'inactive')
                ->first();

            if ($role) {
                return $role->display_name ?: $role->name;
            }

            if ($this->isOwnerOfTenant($tId)) {
                return 'Salon Owner';
            }
        }

        $anyRole = $this->roles()->where('roles.status', '!=', 'inactive')->first();
        if ($anyRole) {
            return $anyRole->display_name ?: $anyRole->name;
        }

        return 'Company Member';
    }

    protected array $memoizedIsOwner = [];
    protected array $memoizedIsCompanyAdmin = [];
    protected array $memoizedRoles = [];
    protected array $memoizedTenantPermissions = [];

    public function hasRole(string $roleName, ?int $tenantId = null): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $cacheKey = ($tenantId ?? 'all') . ':' . strtolower($roleName);
        if (isset($this->memoizedRoles[$cacheKey])) {
            return $this->memoizedRoles[$cacheKey];
        }

        $query = $this->roles()->where(function ($q) use ($roleName) {
            $q->where('roles.name', $roleName)->orWhere('roles.display_name', $roleName);
        })->where('roles.status', '!=', 'inactive');

        if ($tenantId !== null) {
            $query->where('role_user.tenant_id', $tenantId);
        }

        return $this->memoizedRoles[$cacheKey] = $query->exists();
    }

    public function hasPermission(string $permissionName, ?int $tenantId = null): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $tId = $tenantId ?? \App\Services\TenantContext::getTenantId();
        if (!$tId) {
            return false;
        }

        // Salon Owner / Company Admin has all permissions in their company
        if ($this->isCompanyAdmin($tId)) {
            return true;
        }

        if (!isset($this->memoizedTenantPermissions[$tId])) {
            $this->memoizedTenantPermissions[$tId] = \Illuminate\Support\Facades\DB::table('role_user')
                ->join('roles', 'role_user.role_id', '=', 'roles.id')
                ->join('role_permission', 'roles.id', '=', 'role_permission.role_id')
                ->join('permissions', 'role_permission.permission_id', '=', 'permissions.id')
                ->where('role_user.user_id', $this->id)
                ->where('roles.status', '!=', 'inactive')
                ->where(function ($q) use ($tId) {
                    $q->where('role_user.tenant_id', $tId)
                      ->orWhereNull('role_user.tenant_id');
                })
                ->pluck('permissions.name')
                ->all();
        }

        // Map any aliases between new matrix, dot notation, and legacy permission names
        $permissionKeys = [$permissionName];
        $aliasMap = [
            'pos.view' => ['pos.view', 'pos.access'],
            'pos.access' => ['pos.access', 'pos.view'],
            'pos.create' => ['pos.create', 'pos.checkout'],
            'pos.checkout' => ['pos.checkout', 'pos.create'],
            'appointments.edit' => ['appointments.edit', 'appointments.update'],
            'appointments.update' => ['appointments.update', 'appointments.edit'],
            'appointments.delete' => ['appointments.delete', 'appointments.cancel'],
            'appointments.cancel' => ['appointments.cancel', 'appointments.delete'],
            'services.edit' => ['services.edit', 'services.manage'],
            'services.manage' => ['services.manage', 'services.edit'],
            'staff.edit' => ['staff.edit', 'staff.manage'],
            'staff.manage' => ['staff.manage', 'staff.edit'],
            'inventory_products.view' => ['inventory_products.view', 'inventory.products.view', 'inventory.view'],
            'inventory.products.view' => ['inventory_products.view', 'inventory.products.view', 'inventory.view'],
            'inventory.view' => ['inventory.view', 'inventory_products.view', 'inventory.products.view'],
            'inventory_products.create' => ['inventory_products.create', 'inventory.products.create'],
            'inventory.products.create' => ['inventory_products.create', 'inventory.products.create'],
            'inventory_products.edit' => ['inventory_products.edit', 'inventory.products.edit', 'inventory.manage'],
            'inventory.products.edit' => ['inventory_products.edit', 'inventory.products.edit', 'inventory.manage'],
            'inventory.manage' => ['inventory.manage', 'inventory_products.edit', 'inventory.products.edit'],
            'inventory_products.delete' => ['inventory_products.delete', 'inventory.products.delete'],
            'inventory.products.delete' => ['inventory_products.delete', 'inventory.products.delete'],
            'admin_settings.view' => ['admin_settings.view', 'settings.manage', 'settings.view', 'admin.settings.view'],
            'settings.view' => ['admin_settings.view', 'settings.manage', 'settings.view', 'admin.settings.view'],
            'admin.settings.view' => ['admin_settings.view', 'settings.manage', 'settings.view', 'admin.settings.view'],
            'admin_roles.view' => ['admin_roles.view', 'roles.view', 'admin.roles.view', 'settings.roles'],
            'roles.view' => ['admin_roles.view', 'roles.view', 'admin.roles.view', 'settings.roles'],
            'admin.roles.view' => ['admin_roles.view', 'roles.view', 'admin.roles.view', 'settings.roles'],
            'admin_roles.create' => ['admin_roles.create', 'roles.create', 'admin.roles.create'],
            'roles.create' => ['admin_roles.create', 'roles.create', 'admin.roles.create'],
            'admin_roles.edit' => ['admin_roles.edit', 'roles.edit', 'roles.manage', 'admin.roles.edit'],
            'roles.edit' => ['admin_roles.edit', 'roles.edit', 'roles.manage', 'admin.roles.edit'],
            'roles.manage' => ['admin_roles.edit', 'roles.edit', 'roles.manage', 'admin.roles.edit'],
            'admin_roles.delete' => ['admin_roles.delete', 'roles.delete', 'admin.roles.delete'],
            'roles.delete' => ['admin_roles.delete', 'roles.delete', 'admin.roles.delete'],
            'admin_users.view' => ['admin_users.view', 'users.view', 'admin.users.view'],
            'users.view' => ['admin_users.view', 'users.view', 'admin.users.view'],
            'admin_users.create' => ['admin_users.create', 'users.create', 'admin.users.create'],
            'users.create' => ['admin_users.create', 'users.create', 'admin.users.create'],
            'admin_users.edit' => ['admin_users.edit', 'users.edit', 'admin.users.edit'],
            'users.edit' => ['admin_users.edit', 'users.edit', 'admin.users.edit'],
            'admin_users.delete' => ['admin_users.delete', 'users.delete', 'admin.users.delete'],
            'users.delete' => ['admin_users.delete', 'users.delete', 'admin.users.delete'],
            'admin_finance_rules.view' => ['admin_finance_rules.view', 'finance.settings.view', 'finance_rules.view', 'admin.finance-settings.view'],
            'finance.settings.view' => ['admin_finance_rules.view', 'finance.settings.view', 'finance_rules.view', 'admin.finance-settings.view'],
            'finance_rules.view' => ['admin_finance_rules.view', 'finance.settings.view', 'finance_rules.view', 'admin.finance-settings.view'],
            'admin_activity_log.view' => ['admin_activity_log.view', 'activity_log.view', 'admin.activity-log.view'],
            'admin_website_settings.view' => ['admin_website_settings.view', 'website_settings.view', 'admin.website-settings.view'],
        ];

        if (isset($aliasMap[$permissionName])) {
            $permissionKeys = array_unique(array_merge($permissionKeys, $aliasMap[$permissionName]));
        }

        foreach ($permissionKeys as $key) {
            if (in_array($key, $this->memoizedTenantPermissions[$tId], true)) {
                return true;
            }
        }

        return false;
    }

    public function isOwnerOfTenant(int $tenantId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if (isset($this->memoizedIsOwner[$tenantId])) {
            return $this->memoizedIsOwner[$tenantId];
        }

        return $this->memoizedIsOwner[$tenantId] = $this->tenants()
            ->where('tenants.id', $tenantId)
            ->wherePivot('is_owner', true)
            ->wherePivot('status', 'active')
            ->exists();
    }

    public function isCompanyAdmin(?int $tenantId = null): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $tId = $tenantId ?? \App\Services\TenantContext::getTenantId();
        if (!$tId) {
            return false;
        }

        if (isset($this->memoizedIsCompanyAdmin[$tId])) {
            return $this->memoizedIsCompanyAdmin[$tId];
        }

        return $this->memoizedIsCompanyAdmin[$tId] = ($this->isOwnerOfTenant($tId)
            || $this->hasRole('Salon Owner', $tId)
            || $this->hasRole('Company Admin', $tId));
    }

    public function hasBranchAccess(int $branchId, ?int $tenantId = null): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $tId = $tenantId ?? \App\Services\TenantContext::getTenantId();
        if (!$tId) {
            return false;
        }

        // Branch must belong to the active tenant
        $branch = Branch::where('id', $branchId)->where('tenant_id', $tId)->first();
        if (!$branch) {
            return false;
        }

        // Company Admins/Owners have access to all branches in their company
        if ($this->isCompanyAdmin($tId)) {
            return true;
        }

        // Staff member branch assignments
        $staff = $this->staff()->where('tenant_id', $tId)->first();
        if ($staff) {
            return $staff->branches()->where('branches.id', $branchId)->exists();
        }

        return false;
    }
}
