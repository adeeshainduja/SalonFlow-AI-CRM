<x-layouts.app>
    <x-slot name="title">Platform Settings & Telemetry</x-slot>

    <!-- Page Header -->
    <x-page-header title="Platform Settings & SaaS Configurations" subtitle="Global configuration, cluster maintenance states, security parameters, and system policies" :breadcrumbs="['Administration' => null, 'Platform Settings' => null]" />

    @if(session('success'))
        <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-lg flex items-center justify-between max-w-3xl">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800">✕</button>
        </div>
    @endif

    <!-- Settings Card -->
    <div class="salon-card p-6 bg-white border border-gray-200 rounded-xl shadow-xs max-w-3xl">
        <form method="POST" action="{{ route('super-admin.settings.update') }}" class="space-y-6 text-xs">
            @csrf

            <div>
                <h3 class="text-xs font-bold text-gray-900 uppercase tracking-wider mb-3 pb-2 border-b border-gray-200">
                    SaaS Platform Metadata
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-semibold text-gray-900 mb-1">Platform Brand Name</label>
                        <input type="text"
                               name="platform_name"
                               value="SalonFlow AI CRM SaaS"
                               class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    </div>

                    <div>
                        <label class="block font-semibold text-gray-900 mb-1">Platform Support Email</label>
                        <input type="email"
                               name="support_email"
                               value="support@salonflow.internal"
                               class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    </div>

                    <div>
                        <label class="block font-semibold text-gray-900 mb-1">Primary Database Cluster</label>
                        <input type="text"
                               readonly
                               value="MySQL: salon_crm_saas (Port 3307)"
                               class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-gray-600 font-mono text-xs">
                    </div>

                    <div>
                        <label class="block font-semibold text-gray-900 mb-1">Tenant Scoping Mode</label>
                        <input type="text"
                               readonly
                               value="Strict Model Scope (TenantScope)"
                               class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-emerald-700 font-mono text-xs">
                    </div>
                </div>
            </div>

            <div>
                <h3 class="text-xs font-bold text-gray-900 uppercase tracking-wider mb-3 pb-2 border-b border-gray-200">
                    Security & Access Policies
                </h3>

                <div class="space-y-3">
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" name="require_2fa" checked class="mt-0.5 rounded border-gray-300 text-navy focus:ring-navy">
                        <div>
                            <span class="font-semibold text-gray-900 block">Enforce Audited Impersonation Contexts</span>
                            <span class="text-[11px] text-gray-500">All cross-company super admin views must be explicitly authorized and recorded in audit logs.</span>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" name="prevent_cross_tenant" checked disabled class="mt-0.5 rounded border-gray-300 text-navy focus:ring-navy">
                        <div>
                            <span class="font-semibold text-emerald-700 block">Strict Cross-Tenant Rejection (Enforced by Middleware)</span>
                            <span class="text-[11px] text-gray-500">Company A cannot view or manipulate Company B records under any circumstances.</span>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" name="branch_isolation" checked disabled class="mt-0.5 rounded border-gray-300 text-navy focus:ring-navy">
                        <div>
                            <span class="font-semibold text-emerald-700 block">Branch Isolation for Scoped Staff (Enforced)</span>
                            <span class="text-[11px] text-gray-500">Branch-restricted operators receive 403 on non-assigned branches.</span>
                        </div>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-4 border-t border-gray-100">
                <button type="submit" class="btn-primary text-xs py-2 px-5 font-semibold">
                    Save Platform Settings
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
