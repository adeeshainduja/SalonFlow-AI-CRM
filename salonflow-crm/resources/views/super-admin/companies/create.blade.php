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

    @if(isset($errors) && $errors->any())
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
        <!-- Step 3 — Company Administrator Account -->
        <div class="salon-card p-6 bg-white border border-gray-200 rounded-xl shadow-xs">
            <div class="pb-3 mb-5 border-b border-gray-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-gray-900 tracking-tight flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-navy/10 text-navy text-xs font-bold flex items-center justify-center">3</span>
                        <span>Step 3 — Company Administrator Account</span>
                    </h2>
                    <p class="text-[11px] text-gray-500 mt-0.5">Primary tenant administrator credentials for instant login</p>
                </div>
                <span class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Tenant Owner</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Administrator Full Name <span class="text-rose-500">*</span></label>
                    <input type="text"
                           id="review-input-admin-name"
                           name="admin_name"
                           value="{{ old('admin_name') }}"
                           required
                           placeholder="e.g. Jessica Sterling"
                           oninput="document.getElementById('summary-admin-name').innerText = this.value || 'Not specified';"
                           class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Administrator Email <span class="text-rose-500">*</span></label>
                    <input type="email"
                           id="review-input-admin-email"
                           name="admin_email"
                           value="{{ old('admin_email') }}"
                           required
                           placeholder="jessica@luminarystudio.fake"
                           oninput="document.getElementById('summary-admin-email').innerText = this.value || 'Not specified';"
                           class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Used for immediate login at /login.</span>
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
                    <label class="block font-semibold text-gray-900 mb-1">Account Status <span class="text-rose-500">*</span></label>
                    <select name="admin_status"
                            id="review-input-admin-status"
                            onchange="document.getElementById('summary-admin-status').innerText = this.options[this.selectedIndex].text;"
                            class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                        <option value="active" {{ old('admin_status', 'active') === 'active' ? 'selected' : '' }}>Active (Can log in immediately)</option>
                        <option value="inactive" {{ old('admin_status') === 'inactive' ? 'selected' : '' }}>Inactive (Access suspended)</option>
                    </select>
                </div>

                <!-- Password with Show/Hide -->
                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Account Password <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="password"
                               id="admin_password"
                               name="admin_password"
                               required
                               minlength="8"
                               placeholder="Minimum 8 characters"
                               oninput="checkPasswordMatch();"
                               class="w-full pr-10 px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                        <button type="button"
                                onclick="togglePasswordVisibility('admin_password', this)"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 text-xs font-semibold focus:outline-none cursor-pointer">
                            Show
                        </button>
                    </div>
                    <span class="text-[11px] text-gray-500 mt-1 block">Must be at least 8 characters. Hashed using Bcrypt.</span>
                </div>

                <!-- Confirm Password with Show/Hide -->
                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Confirm Password <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="password"
                               id="admin_password_confirmation"
                               name="admin_password_confirmation"
                               required
                               minlength="8"
                               placeholder="Re-type password"
                               oninput="checkPasswordMatch();"
                               class="w-full pr-10 px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                        <button type="button"
                                onclick="togglePasswordVisibility('admin_password_confirmation', this)"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 text-xs font-semibold focus:outline-none cursor-pointer">
                            Show
                        </button>
                    </div>
                    <span id="password-match-indicator" class="text-[11px] text-gray-500 mt-1 block">Must match the password entered above.</span>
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
                    <p class="text-[11px] text-gray-500 mt-0.5">Verify company and administrator configuration before committing</p>
                </div>
                <span class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Final Verification</span>
            </div>

            <!-- Review Summary Card -->
            <div class="p-4 mb-4 bg-gray-50 border border-gray-200 rounded-lg text-xs space-y-3">
                <div class="font-bold text-gray-900 flex items-center gap-1.5 pb-2 border-b border-gray-200">
                    <x-icon name="sparkles" class="w-4 h-4 text-navy" />
                    <span>Provisioning Review Summary</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-[11px]">
                    <div class="p-2.5 bg-white border border-gray-200 rounded-lg space-y-1">
                        <span class="text-gray-400 uppercase font-bold text-[10px]">1. Company Information</span>
                        <div class="font-bold text-gray-900" id="summary-company-name">Pending entry...</div>
                        <div class="font-mono text-gray-500 text-[10px]" id="summary-company-slug">slug: pending</div>
                        <div class="text-gray-600 text-[10px]" id="summary-company-email">email: pending</div>
                    </div>
                    <div class="p-2.5 bg-white border border-gray-200 rounded-lg space-y-1">
                        <span class="text-gray-400 uppercase font-bold text-[10px]">2. Primary Branch</span>
                        <div class="font-bold text-gray-900" id="summary-branch-name">Main Flagship Branch</div>
                        <div class="text-gray-500 text-[10px]">Flagship Operating Location</div>
                        <div class="text-emerald-700 font-semibold text-[10px]">Initial Status: Active</div>
                    </div>
                    <div class="p-2.5 bg-white border border-gray-200 rounded-lg space-y-1">
                        <span class="text-gray-400 uppercase font-bold text-[10px]">3. Company Admin Account</span>
                        <div class="font-bold text-gray-900" id="summary-admin-name">Pending entry...</div>
                        <div class="font-mono text-gray-600 text-[10px]" id="summary-admin-email">email: pending</div>
                        <div class="text-gray-500 text-[10px]">Password: <span class="font-mono font-bold text-gray-700">••••••••</span> (Confidential)</div>
                        <div class="text-gray-600 text-[10px]" id="summary-admin-status">Active (Can log in immediately)</div>
                    </div>
                </div>
            </div>

            <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-lg text-xs space-y-1 mb-6 text-emerald-900">
                <div class="font-bold flex items-center gap-1.5">
                    <span>✓</span> Instant Authentication Ready:
                </div>
                <p class="text-[11px] text-emerald-800">
                    Once created, the Company Administrator can log in directly at <code class="font-mono bg-white px-1 py-0.5 rounded border border-emerald-200 text-emerald-900">/login</code> using the email and password entered above. No mandatory email verification or invite link required.
                </p>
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

    <script>
        function togglePasswordVisibility(inputId, btn) {
            const input = document.getElementById(inputId);
            if (input.type === 'password') {
                input.type = 'text';
                btn.innerText = 'Hide';
            } else {
                input.type = 'password';
                btn.innerText = 'Show';
            }
        }

        function checkPasswordMatch() {
            const pwd = document.getElementById('admin_password').value;
            const confirm = document.getElementById('admin_password_confirmation').value;
            const indicator = document.getElementById('password-match-indicator');

            if (!confirm) {
                indicator.innerText = 'Must match the password entered above.';
                indicator.className = 'text-[11px] text-gray-500 mt-1 block';
            } else if (pwd === confirm) {
                indicator.innerText = '✓ Passwords match.';
                indicator.className = 'text-[11px] text-emerald-600 font-semibold mt-1 block';
            } else {
                indicator.innerText = '✕ Passwords do not match.';
                indicator.className = 'text-[11px] text-rose-600 font-semibold mt-1 block';
            }
        }

        // Live preview sync
        document.addEventListener('DOMContentLoaded', () => {
            const nameInput = document.querySelector('input[name="business_name"]');
            const slugInput = document.getElementById('company-name-slug');
            const emailInput = document.querySelector('input[name="email"]');
            const branchInput = document.querySelector('input[name="main_branch_name"]');

            if (nameInput) {
                nameInput.addEventListener('input', () => {
                    document.getElementById('summary-company-name').innerText = nameInput.value || 'Pending entry...';
                });
                if (nameInput.value) document.getElementById('summary-company-name').innerText = nameInput.value;
            }

            if (slugInput) {
                slugInput.addEventListener('input', () => {
                    document.getElementById('summary-company-slug').innerText = 'slug: ' + (slugInput.value || 'pending');
                });
                if (slugInput.value) document.getElementById('summary-company-slug').innerText = 'slug: ' + slugInput.value;
            }

            if (emailInput) {
                emailInput.addEventListener('input', () => {
                    document.getElementById('summary-company-email').innerText = 'email: ' + (emailInput.value || 'pending');
                });
                if (emailInput.value) document.getElementById('summary-company-email').innerText = 'email: ' + emailInput.value;
            }

            if (branchInput) {
                branchInput.addEventListener('input', () => {
                    document.getElementById('summary-branch-name').innerText = branchInput.value || 'Main Flagship Branch';
                });
            }

            const adminName = document.getElementById('review-input-admin-name');
            const adminEmail = document.getElementById('review-input-admin-email');
            if (adminName && adminName.value) document.getElementById('summary-admin-name').innerText = adminName.value;
            if (adminEmail && adminEmail.value) document.getElementById('summary-admin-email').innerText = adminEmail.value;
        });
    </script>
</x-layouts.app>
