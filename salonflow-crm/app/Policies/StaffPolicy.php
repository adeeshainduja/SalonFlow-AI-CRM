<?php

namespace App\Policies;

use App\Models\Staff;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Auth\Access\HandlesAuthorization;

class StaffPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any staff.
     */
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the staff profile.
     */
    public function view(?User $user, Staff $staff): bool
    {
        if (!$user) {
            return true;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->belongsToTenant($staff->tenant_id);
    }

    /**
     * Determine whether the user can create staff.
     */
    public function create(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        $tenantId = TenantContext::getTenantId();
        if (!$tenantId) {
            return false;
        }

        return $user->isCompanyAdmin($tenantId) || $user->hasPermission('staff.manage', $tenantId) || $user->belongsToTenant($tenantId);
    }

    /**
     * Determine whether the user can update the staff details.
     */
    public function update(?User $user, Staff $staff): bool
    {
        if (!$user) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        // Must belong to the same tenant as the staff member
        if (!$user->belongsToTenant($staff->tenant_id)) {
            return false;
        }

        // Company Admin or Salon Owner has full update permission within their company
        if ($user->isCompanyAdmin($staff->tenant_id) || $user->hasPermission('staff.manage', $staff->tenant_id)) {
            return true;
        }

        // Branch Manager: Can edit permitted staff information within assigned branches if authorized
        if ($user->hasRole('Branch Manager', $staff->tenant_id)) {
            $staffBranchIds = $staff->branches()->pluck('branches.id')->toArray();
            foreach ($staffBranchIds as $bId) {
                if ($user->hasBranchAccess($bId, $staff->tenant_id)) {
                    return true;
                }
            }
        }

        // Receptionist/Cashier: Can view and select, but cannot modify employment or pricing
        return false;
    }

    /**
     * Determine whether the user can deactivate staff (Company Admin only).
     */
    public function deactivate(?User $user, Staff $staff): bool
    {
        if (!$user) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        if (!$user->belongsToTenant($staff->tenant_id)) {
            return false;
        }

        // Deactivation is strictly Company Admin only
        return $user->isCompanyAdmin($staff->tenant_id);
    }

    /**
     * Determine whether the user can delete staff.
     */
    public function delete(?User $user, Staff $staff): bool
    {
        return $this->deactivate($user, $staff);
    }
}
