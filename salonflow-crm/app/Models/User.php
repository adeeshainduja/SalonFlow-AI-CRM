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

    public function hasRole(string $roleName, ?int $tenantId = null): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $query = $this->roles()->where('name', $roleName);

        if ($tenantId !== null) {
            $query->wherePivot('tenant_id', $tenantId);
        }

        return $query->exists();
    }

    public function hasPermission(string $permissionName, ?int $tenantId = null): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $query = $this->roles();

        if ($tenantId !== null) {
            $query->wherePivot('tenant_id', $tenantId);
        }

        return $query->whereHas('permissions', function ($q) use ($permissionName) {
            $q->where('name', $permissionName);
        })->exists();
    }

    public function isOwnerOfTenant(int $tenantId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->tenants()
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

        return $this->isOwnerOfTenant($tId)
            || $this->hasRole('Salon Owner', $tId)
            || $this->hasRole('Company Admin', $tId);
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
