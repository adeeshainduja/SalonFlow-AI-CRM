<x-layouts.super-admin>
    <x-slot name="title">Platform Settings & Telemetry</x-slot>

    <!-- Header Section -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight flex items-center gap-2">
                <span>Platform Settings & SaaS Configurations</span>
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">Global configuration, cluster maintenance states, security parameters, and billing integration</p>
        </div>
    </div>

    <!-- Settings Card -->
    <div class="bg-slate-900 rounded-xl border border-slate-800 p-6 shadow-xl max-w-3xl">
        <form method="POST" action="{{ route('super-admin.settings.update') }}" class="space-y-6 text-xs">
            @csrf

            <div>
                <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider mb-3 pb-2 border-b border-slate-800">
                    SaaS Platform Metadata
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-slate-400 mb-1 font-medium">Platform Brand Name</label>
                        <input type="text" name="platform_name" value="SalonFlow AI CRM SaaS"
                               class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-amber-500">
                    </div>

                    <div>
                        <label class="block text-slate-400 mb-1 font-medium">Platform Support Email</label>
                        <input type="email" name="support_email" value="support@salonflow.internal"
                               class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-amber-500">
                    </div>

                    <div>
                        <label class="block text-slate-400 mb-1 font-medium">Primary Database Cluster</label>
                        <input type="text" readonly value="MySQL: salon_crm_saas (Port 3307)"
                               class="w-full bg-slate-950/60 border border-slate-800/60 rounded-lg px-3 py-2 text-slate-400 font-mono">
                    </div>

                    <div>
                        <label class="block text-slate-400 mb-1 font-medium">Tenant Scoping Mode</label>
                        <input type="text" readonly value="Strict Model Scope (TenantScope)"
                               class="w-full bg-slate-950/60 border border-slate-800/60 rounded-lg px-3 py-2 text-emerald-400 font-mono">
                    </div>
                </div>
            </div>

            <div>
                <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider mb-3 pb-2 border-b border-slate-800">
                    Security & Access Policies
                </h3>

                <div class="space-y-3">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="require_2fa" checked class="rounded bg-slate-950 border-slate-800 text-amber-500 focus:ring-amber-500">
                        <div>
                            <span class="font-medium text-white block">Enforce Audited Impersonation Contexts</span>
                            <span class="text-[11px] text-slate-400">All cross-company super admin views must be explicitly authorized and recorded in audit logs.</span>
                        </div>
                    </label>

                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="prevent_cross_tenant" checked disabled class="rounded bg-slate-950 border-slate-800 text-emerald-500">
                        <div>
                            <span class="font-medium text-emerald-400 block">Strict Cross-Tenant Rejection (Enforced by Middleware)</span>
                            <span class="text-[11px] text-slate-400">Company A cannot view or manipulate Company B records under any circumstances.</span>
                        </div>
                    </label>

                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="branch_isolation" checked disabled class="rounded bg-slate-950 border-slate-800 text-emerald-500">
                        <div>
                            <span class="font-medium text-emerald-400 block">Branch Isolation for Scoped Staff (Enforced)</span>
                            <span class="text-[11px] text-slate-400">Branch-restricted operators receive 403 on non-assigned branches.</span>
                        </div>
                    </label>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-800 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs transition-colors">
                    Save Platform Configuration
                </button>
            </div>
        </form>
    </div>
</x-layouts.super-admin>
