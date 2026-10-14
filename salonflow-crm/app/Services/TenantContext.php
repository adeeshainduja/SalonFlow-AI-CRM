<?php

namespace App\Services;

use App\Models\Tenant;

class TenantContext
{
    protected static ?Tenant $currentTenant = null;
    protected static ?\App\Models\Branch $currentBranch = null;
    protected static bool $ignoreTenantScope = false;

    public static function setTenant(?Tenant $tenant): void
    {
        static::$currentTenant = $tenant;
    }

    public static function setBranch(?\App\Models\Branch $branch): void
    {
        static::$currentBranch = $branch;
    }

    public static function getBranch(): ?\App\Models\Branch
    {
        return static::$currentBranch;
    }

    public static function getBranchId(): ?int
    {
        return static::$currentBranch?->id;
    }

    public static function set(?Tenant $tenant): void
    {
        static::setTenant($tenant);
    }

    public static function runInTenantContext(Tenant $tenant, callable $callback): mixed
    {
        $previous = static::$currentTenant;
        static::setTenant($tenant);

        try {
            return $callback();
        } finally {
            static::setTenant($previous);
        }
    }

    public static function setTenantId(?int $tenantId): void
    {
        if ($tenantId === null) {
            static::$currentTenant = null;
        } else {
            static::$currentTenant = Tenant::find($tenantId);
        }
    }

    public static function getTenant(): ?Tenant
    {
        return static::$currentTenant;
    }

    public static function getTenantId(): ?int
    {
        return static::$currentTenant?->id;
    }

    public static function hasTenant(): bool
    {
        return static::$currentTenant !== null;
    }

    public static function clear(): void
    {
        static::$currentTenant = null;
        static::$currentBranch = null;
        static::$ignoreTenantScope = false;
    }

    public static function withoutTenantScope(callable $callback): mixed
    {
        $previous = static::$ignoreTenantScope;
        static::$ignoreTenantScope = true;

        try {
            return $callback();
        } finally {
            static::$ignoreTenantScope = $previous;
        }
    }

    public static function isScopeIgnored(): bool
    {
        return static::$ignoreTenantScope;
    }
}
