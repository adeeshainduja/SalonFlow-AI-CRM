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
        <div class="mb-6 p-4 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-xl w-full">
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

    <form method="POST" action="{{ route('super-admin.companies.store') }}" class="space-y-6 w-full">
        @csrf

        <!-- Step 1 — Company Details -->
        <div class="salon-card p-6 sm:p-8 bg-white border border-gray-200 rounded-xl shadow-xs w-full">
            <div class="pb-3.5 mb-6 border-b border-gray-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-gray-900 tracking-tight flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-navy/10 text-navy text-xs font-bold flex items-center justify-center">1</span>
                        <span>Step 1 — Company Details</span>
                    </h2>
                    <p class="text-[11px] sm:text-xs text-gray-500 mt-0.5">Core business identity, official contact details, and localization settings</p>
                </div>
                <span class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Required Info</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 sm:gap-6 text-xs">
                <!-- Row 1: Company Name | Company Code -->
                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Company / Salon Name <span class="text-rose-500">*</span></label>
                    <input type="text"
                           name="business_name"
                           value="{{ old('business_name') }}"
                           required
                           placeholder="e.g. Luminary Hair Studio & Spa"
                           oninput="const slugInput = document.getElementById('company-name-slug'); if (!slugInput.dataset.touched) { slugInput.value = this.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, ''); document.getElementById('summary-company-slug').innerText = 'slug: ' + (slugInput.value || 'pending'); }"
                           class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Full legal or public trading name of the salon business.</span>
                </div>

                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Company Code / Identifier <span class="text-rose-500">*</span></label>
                    <input type="text"
                           id="company-name-slug"
                           name="name"
                           value="{{ old('name') }}"
                           required
                           placeholder="e.g. luminary-studio"
                           oninput="this.dataset.touched = true; document.getElementById('summary-company-slug').innerText = 'slug: ' + (this.value || 'pending');"
                           class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 font-mono placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Unique identifier for database scoping (lowercase letters, numbers, hyphens).</span>
                </div>

                <!-- Row 2: Official Company Email | Phone Number -->
                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Official Company Email <span class="text-rose-500">*</span></label>
                    <input type="email"
                           name="email"
                           value="{{ old('email') }}"
                           required
                           placeholder="e.g. concierge@luminarystudio.com"
                           class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Primary contact address for platform communications and notifications.</span>
                </div>

                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Phone Number</label>
                    <input type="text"
                           name="phone"
                           value="{{ old('phone') }}"
                           placeholder="+1 (555) 789-0123"
                           class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Main customer service or salon reception line.</span>
                </div>

                <!-- Row 3: Headquarters Address (Full Width) -->
                <div class="md:col-span-2 min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Headquarters Address</label>
                    <input type="text"
                           name="address"
                           value="{{ old('address') }}"
                           placeholder="e.g. 550 Fifth Avenue, Suite 400, New York, NY"
                           class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Physical billing or corporate headquarters address.</span>
                </div>

                <!-- Row 4: Country | Operating Currency -->
                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Country <span class="text-rose-500">*</span></label>
                    <select name="country" class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                        <option value="US" {{ old('country', 'US') === 'US' ? 'selected' : '' }}>United States (US)</option>
                        <option value="UK" {{ old('country') === 'UK' ? 'selected' : '' }}>United Kingdom (UK)</option>
                        <option value="CA" {{ old('country') === 'CA' ? 'selected' : '' }}>Canada (CA)</option>
                        <option value="AU" {{ old('country') === 'AU' ? 'selected' : '' }}>Australia (AU)</option>
                        <option value="LK" {{ old('country') === 'LK' ? 'selected' : '' }}>Sri Lanka (LK)</option>
                        <option value="SG" {{ old('country') === 'SG' ? 'selected' : '' }}>Singapore (SG)</option>
                        <option value="AE" {{ old('country') === 'AE' ? 'selected' : '' }}>United Arab Emirates (AE)</option>
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Operating Currency <span class="text-rose-500">*</span></label>
                    <select name="currency" class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                        <option value="USD" {{ old('currency', 'USD') === 'USD' ? 'selected' : '' }}>USD ($)</option>
                        <option value="GBP" {{ old('currency') === 'GBP' ? 'selected' : '' }}>GBP (£)</option>
                        <option value="EUR" {{ old('currency') === 'EUR' ? 'selected' : '' }}>EUR (€)</option>
                        <option value="AUD" {{ old('currency') === 'AUD' ? 'selected' : '' }}>AUD ($)</option>
                        <option value="CAD" {{ old('currency') === 'CAD' ? 'selected' : '' }}>CAD ($)</option>
                        <option value="LKR" {{ old('currency') === 'LKR' ? 'selected' : '' }}>LKR (Rs)</option>
                        <option value="SGD" {{ old('currency') === 'SGD' ? 'selected' : '' }}>SGD ($)</option>
                        <option value="AED" {{ old('currency') === 'AED' ? 'selected' : '' }}>AED (AED)</option>
                    </select>
                </div>

                <!-- Row 5: Timezone | Initial Status -->
                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Timezone <span class="text-rose-500">*</span></label>
                    <select name="timezone" class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                        <option value="America/New_York" {{ old('timezone', 'America/New_York') === 'America/New_York' ? 'selected' : '' }}>America/New_York (EST)</option>
                        <option value="America/Chicago" {{ old('timezone') === 'America/Chicago' ? 'selected' : '' }}>America/Chicago (CST)</option>
                        <option value="America/Los_Angeles" {{ old('timezone') === 'America/Los_Angeles' ? 'selected' : '' }}>America/Los_Angeles (PST)</option>
                        <option value="Europe/London" {{ old('timezone') === 'Europe/London' ? 'selected' : '' }}>Europe/London (GMT)</option>
                        <option value="Europe/Paris" {{ old('timezone') === 'Europe/Paris' ? 'selected' : '' }}>Europe/Paris (CET)</option>
                        <option value="Asia/Colombo" {{ old('timezone') === 'Asia/Colombo' ? 'selected' : '' }}>Asia/Colombo (IST)</option>
                        <option value="Asia/Singapore" {{ old('timezone') === 'Asia/Singapore' ? 'selected' : '' }}>Asia/Singapore (SGT)</option>
                        <option value="Asia/Dubai" {{ old('timezone') === 'Asia/Dubai' ? 'selected' : '' }}>Asia/Dubai (GST)</option>
                        <option value="Australia/Sydney" {{ old('timezone') === 'Australia/Sydney' ? 'selected' : '' }}>Australia/Sydney (AEST)</option>
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Initial Status</label>
                    <div class="flex items-center gap-2 px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-lg text-gray-700 text-xs font-medium">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                        <span>Active (Ready for operations)</span>
                    </div>
                    <span class="text-[11px] text-gray-500 mt-1 block">New companies are initialized as Active immediately upon creation.</span>
                </div>
            </div>
        </div>

        <!-- Step 2 — Primary Branch -->
        <div class="salon-card p-6 sm:p-8 bg-white border border-gray-200 rounded-xl shadow-xs w-full">
            <div class="pb-3.5 mb-6 border-b border-gray-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-gray-900 tracking-tight flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-navy/10 text-navy text-xs font-bold flex items-center justify-center">2</span>
                        <span>Step 2 — Primary Branch</span>
                    </h2>
                    <p class="text-[11px] sm:text-xs text-gray-500 mt-0.5">Initial operating location for appointments, staff, chairs, and POS terminal</p>
                </div>
                <span class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Flagship Location</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 sm:gap-6 text-xs">
                <div class="md:col-span-2 min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Main Branch Name <span class="text-rose-500">*</span></label>
                    <input type="text"
                           name="main_branch_name"
                           value="{{ old('main_branch_name') }}"
                           required
                           placeholder="e.g. Flagship Studio - Midtown Manhattan"
                           oninput="document.getElementById('summary-branch-name').innerText = this.value || 'Main Flagship Branch';"
                           class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Every salon company starts with one default primary branch. Company Admins can add more branches later.</span>
                </div>
            </div>
        </div>

        <!-- Step 3 — Company Administrator Account -->
        <div class="salon-card p-6 sm:p-8 bg-white border border-gray-200 rounded-xl shadow-xs w-full">
            <div class="pb-3.5 mb-6 border-b border-gray-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-gray-900 tracking-tight flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-navy/10 text-navy text-xs font-bold flex items-center justify-center">3</span>
                        <span>Step 3 — Company Administrator Account</span>
                    </h2>
                    <p class="text-[11px] sm:text-xs text-gray-500 mt-0.5">Primary tenant administrator credentials for instant login and onboarding</p>
                </div>
                <span class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Tenant Owner</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 sm:gap-6 text-xs">
                <!-- Row 1: Full Name | Email -->
                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Administrator Full Name <span class="text-rose-500">*</span></label>
                    <input type="text"
                           id="review-input-admin-name"
                           name="admin_name"
                           value="{{ old('admin_name') }}"
                           required
                           placeholder="e.g. Jessica Sterling"
                           oninput="document.getElementById('summary-admin-name').innerText = this.value || 'Pending entry...';"
                           class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Full legal name of the salon owner or general manager.</span>
                </div>

                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Administrator Email <span class="text-rose-500">*</span></label>
                    <input type="email"
                           id="review-input-admin-email"
                           name="admin_email"
                           value="{{ old('admin_email') }}"
                           required
                           placeholder="e.g. jessica@luminarystudio.com"
                           oninput="document.getElementById('summary-admin-email').innerText = this.value || 'Pending entry...';"
                           class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Used for immediate login at /login.</span>
                </div>

                <!-- Row 2: Phone | Role -->
                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Administrator Phone</label>
                    <input type="text"
                           name="admin_phone"
                           value="{{ old('admin_phone') }}"
                           placeholder="+1 (555) 789-0124"
                           class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Direct mobile or emergency contact line.</span>
                </div>

                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Assigned Role & Access Tier</label>
                    <div class="flex items-center gap-2 px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-lg text-gray-700 text-xs font-medium">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                        <span>Company Administrator (Tenant Owner)</span>
                        <span class="ml-auto text-[10px] bg-navy/10 text-navy px-1.5 py-0.5 rounded font-mono font-semibold uppercase">Root Access</span>
                    </div>
                    <input type="hidden" name="admin_status" value="{{ old('admin_status', 'active') }}">
                    <span class="text-[11px] text-gray-500 mt-1 block">Grants full management rights over this company's branches, staff, catalog, and finance.</span>
                </div>

                <!-- Row 3: Password | Confirm Password (ALIGNED SIDE-BY-SIDE) -->
                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Account Password <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="password"
                               id="admin_password"
                               name="admin_password"
                               required
                               minlength="8"
                               placeholder="Minimum 8 characters"
                               oninput="checkPasswordMatch();"
                               class="w-full pr-12 px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                        <button type="button"
                                onclick="togglePasswordVisibility('admin_password', this)"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-navy text-xs font-semibold focus:outline-none cursor-pointer">
                            Show
                        </button>
                    </div>
                    <span class="text-[11px] text-gray-500 mt-1 block">Must be at least 8 characters. Hashed using Bcrypt.</span>
                </div>

                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Confirm Password <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="password"
                               id="admin_password_confirmation"
                               name="admin_password_confirmation"
                               required
                               minlength="8"
                               placeholder="Re-type password"
                               oninput="checkPasswordMatch();"
                               class="w-full pr-12 px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                        <button type="button"
                                onclick="togglePasswordVisibility('admin_password_confirmation', this)"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-navy text-xs font-semibold focus:outline-none cursor-pointer">
                            Show
                        </button>
                    </div>
                    <span id="password-match-indicator" class="text-[11px] text-gray-500 mt-1 block">Must match the password entered above.</span>
                </div>
            </div>
        </div>

        <!-- Step 4 — Review & Create -->
        <div class="salon-card p-6 sm:p-8 bg-white border border-gray-200 rounded-xl shadow-xs w-full">
            <div class="pb-3.5 mb-5 border-b border-gray-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-gray-900 tracking-tight flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-navy/10 text-navy text-xs font-bold flex items-center justify-center">4</span>
                        <span>Step 4 — Review & Create</span>
                    </h2>
                    <p class="text-[11px] sm:text-xs text-gray-500 mt-0.5">Verify company and administrator configuration before committing</p>
                </div>
                <span class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Final Verification</span>
            </div>

            <!-- Review Summary Card (Full Width) -->
            <div class="p-4 sm:p-5 mb-5 bg-gray-50 border border-gray-200 rounded-xl text-xs space-y-4 w-full">
                <div class="font-bold text-gray-900 flex items-center gap-2 pb-2.5 border-b border-gray-200">
                    <x-icon name="sparkles" class="w-4 h-4 text-navy shrink-0" />
                    <span>Provisioning Review Summary</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                    <div class="p-3.5 bg-white border border-gray-200 rounded-lg space-y-1.5 shadow-2xs min-w-0">
                        <span class="text-gray-400 uppercase font-bold text-[10px] tracking-wider block">1. Company Information</span>
                        <div class="font-bold text-gray-900 text-sm truncate" id="summary-company-name">Pending entry...</div>
                        <div class="font-mono text-gray-500 text-[11px] truncate" id="summary-company-slug">slug: pending</div>
                        <div class="text-gray-600 text-[11px] truncate" id="summary-company-email">email: pending</div>
                    </div>
                    <div class="p-3.5 bg-white border border-gray-200 rounded-lg space-y-1.5 shadow-2xs min-w-0">
                        <span class="text-gray-400 uppercase font-bold text-[10px] tracking-wider block">2. Primary Branch</span>
                        <div class="font-bold text-gray-900 text-sm truncate" id="summary-branch-name">Main Flagship Branch</div>
                        <div class="text-gray-500 text-[11px]">Flagship Operating Location</div>
                        <div class="text-emerald-700 font-semibold text-[11px] flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Initial Status: Active
                        </div>
                    </div>
                    <div class="p-3.5 bg-white border border-gray-200 rounded-lg space-y-1.5 shadow-2xs min-w-0">
                        <span class="text-gray-400 uppercase font-bold text-[10px] tracking-wider block">3. Company Admin Account</span>
                        <div class="font-bold text-gray-900 text-sm truncate" id="summary-admin-name">Pending entry...</div>
                        <div class="font-mono text-gray-600 text-[11px] truncate" id="summary-admin-email">email: pending</div>
                        <div class="text-gray-500 text-[11px]">Password: <span class="font-mono font-bold text-gray-700">••••••••</span> (Confidential)</div>
                        <div class="text-gray-600 text-[11px]">Role: Company Administrator</div>
                    </div>
                </div>
            </div>

            <!-- Instant Authentication Ready Notice -->
            <div class="p-3.5 sm:p-4 bg-emerald-50 border border-emerald-200 rounded-xl text-xs space-y-1 mb-6 text-emerald-900 w-full">
                <div class="font-bold flex items-center gap-1.5 text-emerald-950">
                    <span>✓</span> Instant Authentication Ready:
                </div>
                <p class="text-[11px] text-emerald-800 leading-relaxed">
                    Once created, the Company Administrator can log in directly at <code class="font-mono bg-white px-1.5 py-0.5 rounded border border-emerald-200 text-emerald-900">/login</code> using the email and password entered above. No mandatory email verification or invite link required.
                </p>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                <a href="{{ route('super-admin.companies.index') }}" class="btn-secondary text-xs py-2.5 px-5">
                    Cancel
                </a>
                <button type="submit" class="btn-primary text-xs py-2.5 px-6 font-semibold shadow-xs">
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
