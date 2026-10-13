<x-layouts.super-admin>
    <x-slot name="title">Provision New Salon Company</x-slot>

    <!-- Header Section -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 mb-1">
                <a href="{{ route('super-admin.companies.index') }}" class="hover:text-amber-400">Companies</a>
                <span>/</span>
                <span class="text-white">Provision New Tenant</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight">Provision New Salon SaaS Company</h1>
            <p class="text-xs text-slate-400 mt-0.5">Automated multi-tenant database provisioning, initial branch creation, and secure administrator invitation</p>
        </div>

        <a href="{{ route('super-admin.companies.index') }}" class="text-xs bg-slate-800 hover:bg-slate-700 text-slate-300 px-3 py-1.5 rounded-lg border border-slate-700">
            ← Back to Directory
        </a>
    </div>

    <!-- Provisioning Information Card -->
    <div class="bg-amber-500/10 border border-amber-500/20 rounded-xl p-4 mb-6 text-xs text-amber-200 leading-relaxed">
        <div class="font-bold text-amber-300 flex items-center gap-1.5 mb-1">
            <span>🛡️</span> Security & Architectural Workflow:
        </div>
        <ol class="list-decimal list-inside space-y-0.5 text-[11px] text-amber-200/90 ml-1">
            <li>Atomic transaction writes tenant record into <code class="font-mono text-white">tenants</code>.</li>
            <li>Provisions default flagship location into <code class="font-mono text-white">branches</code>.</li>
            <li>Links Company Admin user, creates <code class="font-mono text-white">tenant_user</code> membership, and assigns tenant-scoped <code class="font-mono text-white">Salon Owner</code> role.</li>
            <li>Initializes standard tenant configuration in <code class="font-mono text-white">tenant_settings</code>.</li>
            <li>Generates a cryptographically secure password setup invitation token (no plain-text passwords sent).</li>
            <li>Audits the provisioning operation into <code class="font-mono text-white">audit_logs</code>.</li>
        </ol>
    </div>

    <!-- Creation Form Card -->
    <div class="bg-slate-900 rounded-xl border border-slate-800 p-6 shadow-xl">
        <form method="POST" action="{{ route('super-admin.companies.store') }}" class="space-y-6">
            @csrf

            <!-- Section 1: Company Information -->
            <div>
                <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider mb-3 pb-2 border-b border-slate-800 flex items-center gap-2">
                    <span>1.</span> Company Details
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <label class="block text-slate-400 mb-1 font-medium">Business / Salon Name <span class="text-rose-400">*</span></label>
                        <input type="text" name="business_name" value="{{ old('business_name') }}" required
                               placeholder="e.g. Luminary Hair Studio & Spa"
                               oninput="const slugInput = document.getElementById('company-name-slug'); if (!slugInput.dataset.touched) { slugInput.value = this.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, ''); }"
                               class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white placeholder-slate-600 focus:outline-none focus:border-amber-500">
                    </div>

                    <div>
                        <label class="block text-slate-400 mb-1 font-medium">Unique Identifier / Slug (alpha-dash) <span class="text-rose-400">*</span></label>
                        <input type="text" id="company-name-slug" name="name" value="{{ old('name') }}" required
                               placeholder="e.g. luminary-studio"
                               oninput="this.dataset.touched = true;"
                               class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white placeholder-slate-600 font-mono text-xs focus:outline-none focus:border-amber-500">
                        <span class="text-[10px] text-slate-500 mt-1 block">Used for tenant subdomain routing and database scoping.</span>
                    </div>

                    <div>
                        <label class="block text-slate-400 mb-1 font-medium">Official Company Email <span class="text-rose-400">*</span></label>
                        <input type="email" name="email" value="{{ old('email') }}" required
                               placeholder="concierge@luminarystudio.fake"
                               class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white placeholder-slate-600 focus:outline-none focus:border-amber-500">
                    </div>

                    <div>
                        <label class="block text-slate-400 mb-1 font-medium">Phone Number</label>
                        <input type="text" name="phone" value="{{ old('phone') }}"
                               placeholder="+1 (555) 789-0123"
                               class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white placeholder-slate-600 focus:outline-none focus:border-amber-500">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-slate-400 mb-1 font-medium">Headquarters Address</label>
                        <input type="text" name="address" value="{{ old('address') }}"
                               placeholder="550 Fifth Avenue, Suite 400, New York, NY"
                               class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white placeholder-slate-600 focus:outline-none focus:border-amber-500">
                    </div>

                    <div>
                        <label class="block text-slate-400 mb-1 font-medium">Country <span class="text-rose-400">*</span></label>
                        <select name="country" class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-amber-500">
                            <option value="US" {{ old('country', 'US') === 'US' ? 'selected' : '' }}>United States (US)</option>
                            <option value="UK" {{ old('country') === 'UK' ? 'selected' : '' }}>United Kingdom (UK)</option>
                            <option value="CA" {{ old('country') === 'CA' ? 'selected' : '' }}>Canada (CA)</option>
                            <option value="AU" {{ old('country') === 'AU' ? 'selected' : '' }}>Australia (AU)</option>
                            <option value="LK" {{ old('country') === 'LK' ? 'selected' : '' }}>Sri Lanka (LK)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-slate-400 mb-1 font-medium">Operating Currency <span class="text-rose-400">*</span></label>
                        <select name="currency" class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-amber-500">
                            <option value="USD" {{ old('currency', 'USD') === 'USD' ? 'selected' : '' }}>USD ($)</option>
                            <option value="EUR" {{ old('currency') === 'EUR' ? 'selected' : '' }}>EUR (€)</option>
                            <option value="GBP" {{ old('currency') === 'GBP' ? 'selected' : '' }}>GBP (£)</option>
                            <option value="CAD" {{ old('currency') === 'CAD' ? 'selected' : '' }}>CAD ($)</option>
                            <option value="AUD" {{ old('currency') === 'AUD' ? 'selected' : '' }}>AUD ($)</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-slate-400 mb-1 font-medium">Business Timezone <span class="text-rose-400">*</span></label>
                        <select name="timezone" class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-amber-500">
                            <option value="America/New_York" {{ old('timezone', 'America/New_York') === 'America/New_York' ? 'selected' : '' }}>America/New_York (Eastern Time)</option>
                            <option value="America/Chicago" {{ old('timezone') === 'America/Chicago' ? 'selected' : '' }}>America/Chicago (Central Time)</option>
                            <option value="America/Denver" {{ old('timezone') === 'America/Denver' ? 'selected' : '' }}>America/Denver (Mountain Time)</option>
                            <option value="America/Los_Angeles" {{ old('timezone') === 'America/Los_Angeles' ? 'selected' : '' }}>America/Los_Angeles (Pacific Time)</option>
                            <option value="Europe/London" {{ old('timezone') === 'Europe/London' ? 'selected' : '' }}>Europe/London (GMT)</option>
                            <option value="Asia/Colombo" {{ old('timezone') === 'Asia/Colombo' ? 'selected' : '' }}>Asia/Colombo (IST)</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Section 2: Flagship Branch Location -->
            <div>
                <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider mb-3 pb-2 border-b border-slate-800 flex items-center gap-2">
                    <span>2.</span> Primary Flagship Branch
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div class="sm:col-span-2">
                        <label class="block text-slate-400 mb-1 font-medium">Main Branch Name <span class="text-rose-400">*</span></label>
                        <input type="text" name="main_branch_name" value="{{ old('main_branch_name', 'Downtown Flagship') }}" required
                               placeholder="e.g. Downtown Flagship Salon"
                               class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white placeholder-slate-600 focus:outline-none focus:border-amber-500">
                        <span class="text-[10px] text-slate-500 mt-1 block">Initial operating location created automatically for this tenant.</span>
                    </div>
                </div>
            </div>

            <!-- Section 3: Company Administrator Provisioning -->
            <div>
                <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider mb-3 pb-2 border-b border-slate-800 flex items-center gap-2">
                    <span>3.</span> Initial Company Administrator Account
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <label class="block text-slate-400 mb-1 font-medium">Administrator Full Name <span class="text-rose-400">*</span></label>
                        <input type="text" name="admin_name" value="{{ old('admin_name') }}" required
                               placeholder="e.g. Victoria Sterling"
                               class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white placeholder-slate-600 focus:outline-none focus:border-amber-500">
                    </div>

                    <div>
                        <label class="block text-slate-400 mb-1 font-medium">Administrator Email Address <span class="text-rose-400">*</span></label>
                        <input type="email" name="admin_email" value="{{ old('admin_email') }}" required
                               placeholder="victoria@luminarystudio.fake"
                               class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white placeholder-slate-600 focus:outline-none focus:border-amber-500">
                        <span class="text-[10px] text-slate-500 mt-1 block">The administrator setup invitation link will be scoped to this email address.</span>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-slate-400 mb-1 font-medium">Administrator Phone</label>
                        <input type="text" name="admin_phone" value="{{ old('admin_phone') }}"
                               placeholder="+1 (555) 019-2834"
                               class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white placeholder-slate-600 focus:outline-none focus:border-amber-500">
                    </div>
                </div>
            </div>

            <!-- Submit Button Bar -->
            <div class="pt-4 border-t border-slate-800 flex items-center justify-between">
                <a href="{{ route('super-admin.companies.index') }}" class="text-xs text-slate-400 hover:text-white">
                    Cancel & Return
                </a>

                <button type="submit"
                        class="px-5 py-2.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs transition-colors flex items-center gap-2 shadow-lg shadow-amber-500/10">
                    <span>⚡</span> Provision Tenant & Issue Invitation
                </button>
            </div>
        </form>
    </div>
</x-layouts.super-admin>
