<x-layouts.app>
    <x-slot name="title">Create Company - Platform Administration</x-slot>

    <!-- Page Header -->
    <x-page-header title="Create Company" subtitle="Provision new multi-tenant salon, establish primary branch, and invite company administrator" :breadcrumbs="['Companies' => route('super-admin.companies.index'), 'Create Company' => null]">
        <x-slot name="actions">
            <a href="{{ route('super-admin.companies.index') }}" class="btn-secondary text-xs">
                ← Back to Directory
            </a>
        </x-slot>
    </x-page-header>

    @if($errors->any())
        <div class="mb-6 p-4 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-xl">
            <div class="font-bold mb-1.5 flex items-center gap-1.5 text-rose-900">
                <span>⚠️</span> Please correct the following errors:
            </div>
            <ul class="list-disc list-inside space-y-1 text-rose-700">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('super-admin.companies.store') }}" class="space-y-6 max-w-4xl">
        @csrf

        <!-- Step 1 — Company Details -->
        <div class="salon-card p-6 bg-white border border-gray-200 rounded-xl shadow-xs">
            <div class="pb-3 mb-5 border-b border-gray-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-gray-900 tracking-tight flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-navy/10 text-navy text-xs font-bold flex items-center justify-center">1</span>
                        <span>Step 1 — Company Details</span>
                    </h2>
                    <p class="text-[11px] text-gray-500 mt-0.5">Core business identity, official contact details, and localization settings</p>
                </div>
                <span class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Required Info</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Company / Salon Name <span class="text-rose-500">*</span></label>
                    <input type="text"
                           name="business_name"
                           value="{{ old('business_name') }}"
                           required
                           placeholder="e.g. Luminary Hair Studio & Spa"
                           oninput="const slugInput = document.getElementById('company-name-slug'); if (!slugInput.dataset.touched) { slugInput.value = this.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, ''); }"
                           class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Full legal or public trading name of the salon business.</span>
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Company Code / Identifier <span class="text-rose-500">*</span></label>
                    <input type="text"
                           id="company-name-slug"
                           name="name"
                           value="{{ old('name') }}"
                           required
                           placeholder="e.g. luminary-studio"
                           oninput="this.dataset.touched = true;"
                           class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 font-mono placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Unique identifier for database scoping (lowercase letters, numbers, hyphens).</span>
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Official Company Email <span class="text-rose-500">*</span></label>
                    <input type="email"
                           name="email"
                           value="{{ old('email') }}"
                           required
                           placeholder="concierge@luminarystudio.fake"
                           class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Primary contact address for platform communications.</span>
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Phone Number</label>
                    <input type="text"
                           name="phone"
                           value="{{ old('phone') }}"
                           placeholder="+1 (555) 789-0123"
                           class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Main customer service or salon reception line.</span>
                </div>

                <div class="sm:col-span-2">
                    <label class="block font-semibold text-gray-900 mb-1">Headquarters Address</label>
                    <input type="text"
                           name="address"
                           value="{{ old('address') }}"
                           placeholder="550 Fifth Avenue, Suite 400, New York, NY"
                           class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Country <span class="text-rose-500">*</span></label>
                    <select name="country" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                        <option value="US" {{ old('country', 'US') === 'US' ? 'selected' : '' }}>United States (US)</option>
                        <option value="UK" {{ old('country') === 'UK' ? 'selected' : '' }}>United Kingdom (UK)</option>
                        <option value="CA" {{ old('country') === 'CA' ? 'selected' : '' }}>Canada (CA)</option>
                        <option value="AU" {{ old('country') === 'AU' ? 'selected' : '' }}>Australia (AU)</option>
                        <option value="LK" {{ old('country') === 'LK' ? 'selected' : '' }}>Sri Lanka (LK)</option>
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Operating Currency <span class="text-rose-500">*</span></label>
                    <select name="currency" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                        <option value="USD" {{ old('currency', 'USD') === 'USD' ? 'selected' : '' }}>USD ($)</option>
                        <option value="GBP" {{ old('currency') === 'GBP' ? 'selected' : '' }}>GBP (£)</option>
                        <option value="EUR" {{ old('currency') === 'EUR' ? 'selected' : '' }}>EUR (€)</option>
                        <option value="AUD" {{ old('currency') === 'AUD' ? 'selected' : '' }}>AUD ($)</option>
                        <option value="CAD" {{ old('currency') === 'CAD' ? 'selected' : '' }}>CAD ($)</option>
                        <option value="LKR" {{ old('currency') === 'LKR' ? 'selected' : '' }}>LKR (Rs)</option>
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Timezone <span class="text-rose-500">*</span></label>
                    <select name="timezone" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                        <option value="America/New_York" {{ old('timezone', 'America/New_York') === 'America/New_York' ? 'selected' : '' }}>America/New_York (EST)</option>
                        <option value="America/Chicago" {{ old('timezone') === 'America/Chicago' ? 'selected' : '' }}>America/Chicago (CST)</option>
                        <option value="America/Los_Angeles" {{ old('timezone') === 'America/Los_Angeles' ? 'selected' : '' }}>America/Los_Angeles (PST)</option>
                        <option value="Europe/London" {{ old('timezone') === 'Europe/London' ? 'selected' : '' }}>Europe/London (GMT)</option>
                        <option value="Europe/Paris" {{ old('timezone') === 'Europe/Paris' ? 'selected' : '' }}>Europe/Paris (CET)</option>
                        <option value="Asia/Colombo" {{ old('timezone') === 'Asia/Colombo' ? 'selected' : '' }}>Asia/Colombo (IST)</option>
                        <option value="Australia/Sydney" {{ old('timezone') === 'Australia/Sydney' ? 'selected' : '' }}>Australia/Sydney (AEST)</option>
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Initial Status</label>
                    <input type="text" disabled value="Active" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-gray-500 text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">New companies are initialized as Active immediately upon creation.</span>
                </div>
            </div>
        </div>

        <!-- Step 2 — Primary Branch -->
        <div class="salon-card p-6 bg-white border border-gray-200 rounded-xl shadow-xs">
            <div class="pb-3 mb-5 border-b border-gray-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-gray-900 tracking-tight flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-navy/10 text-navy text-xs font-bold flex items-center justify-center">2</span>
                        <span>Step 2 — Primary Branch</span>
                    </h2>
                    <p class="text-[11px] text-gray-500 mt-0.5">Initial operating location for appointments, staff, chairs, and POS terminal</p>
                </div>
                <span class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Flagship Location</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-gray-900 mb-1">Main Branch Name <span class="text-rose-500">*</span></label>
                    <input type="text"
                           name="main_branch_name"
                           value="{{ old('main_branch_name', 'Main Flagship Branch') }}"
                           required
                           placeholder="e.g. Flagship Studio - Midtown Manhattan"
                           class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Every salon company starts with one default primary branch. Company Admins can add more branches later.</span>
                </div>
            </div>
        </div>

        <!-- Step 3 — Company Administrator -->
        <div class="salon-card p-6 bg-white border border-gray-200 rounded-xl shadow-xs">
            <div class="pb-3 mb-5 border-b border-gray-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-gray-900 tracking-tight flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-navy/10 text-navy text-xs font-bold flex items-center justify-center">3</span>
                        <span>Step 3 — Company Administrator</span>
                    </h2>
                    <p class="text-[11px] text-gray-500 mt-0.5">Tenant owner account credentials and single-use password invitation link</p>
                </div>
                <span class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Tenant Owner</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Administrator Full Name <span class="text-rose-500">*</span></label>
                    <input type="text"
                           name="admin_name"
                           value="{{ old('admin_name') }}"
                           required
                           placeholder="e.g. Jessica Sterling"
                           class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Administrator Email <span class="text-rose-500">*</span></label>
                    <input type="email"
                           name="admin_email"
                           value="{{ old('admin_email') }}"
                           required
                           placeholder="jessica@luminarystudio.fake"
                           class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Used for login authentication and password setup invitations.</span>
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Administrator Phone</label>
                    <input type="text"
                           name="admin_phone"
                           value="{{ old('admin_phone') }}"
                           placeholder="+1 (555) 789-0124"
                           class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Assigned Platform Role</label>
                    <input type="text" disabled value="Salon Owner (Tenant Admin)" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-gray-500 text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Full administrative control scoped strictly to this salon company.</span>
                </div>
            </div>
        </div>

        <!-- Step 4 — Review & Create -->
        <div class="salon-card p-6 bg-white border border-gray-200 rounded-xl shadow-xs">
            <div class="pb-3 mb-4 border-b border-gray-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-gray-900 tracking-tight flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-navy/10 text-navy text-xs font-bold flex items-center justify-center">4</span>
                        <span>Step 4 — Review & Create</span>
                    </h2>
                    <p class="text-[11px] text-gray-500 mt-0.5">Verify automated provisioning operations before committing to database</p>
                </div>
            </div>

            <div class="p-4 bg-gray-50 border border-gray-200 rounded-lg text-xs space-y-2 mb-6 text-gray-700">
                <div class="font-bold text-gray-900 flex items-center gap-1.5">
                    <x-icon name="sparkles" class="w-4 h-4 text-navy" />
                    <span>Automated Tenant Provisioning Sequence:</span>
                </div>
                <ul class="list-disc list-inside space-y-1 text-[11px] text-gray-600 pl-1">
                    <li>Writes tenant record into <code class="font-mono text-gray-900 bg-white px-1 py-0.5 border border-gray-200 rounded">tenants</code> table.</li>
                    <li>Provisions primary flagship branch into <code class="font-mono text-gray-900 bg-white px-1 py-0.5 border border-gray-200 rounded">branches</code> table.</li>
                    <li>Creates or links Company Admin user with <code class="font-mono text-gray-900 bg-white px-1 py-0.5 border border-gray-200 rounded">Salon Owner</code> tenant role.</li>
                    <li>Initializes standard tenant configuration in <code class="font-mono text-gray-900 bg-white px-1 py-0.5 border border-gray-200 rounded">tenant_settings</code>.</li>
                    <li>Generates a cryptographically secure, single-use password setup invitation token.</li>
                    <li>Records complete audit entry in <code class="font-mono text-gray-900 bg-white px-1 py-0.5 border border-gray-200 rounded">audit_logs</code>.</li>
                </ul>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('super-admin.companies.index') }}" class="btn-secondary text-xs py-2 px-4">
                    Cancel
                </a>
                <button type="submit" class="btn-primary text-xs py-2.5 px-6 font-semibold">
                    Create & Provision Company
                </button>
            </div>
        </div>
    </form>
</x-layouts.app>
