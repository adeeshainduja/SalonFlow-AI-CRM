<x-layouts.app>
    <x-slot name="title">Create Company - Platform Administration</x-slot>

    <!-- Page Header -->
    <x-page-header title="Create Company" subtitle="Provision new multi-tenant Sri Lankan salon, establish primary branch, and invite company administrator" :breadcrumbs="['Companies' => route('super-admin.companies.index'), 'Create Company' => null]">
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
                    <p class="text-[11px] sm:text-xs text-gray-500 mt-0.5">Core Sri Lankan business identity, official contact coordinates, and registered address</p>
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
                           placeholder="e.g. concierge@luminarystudio.lk"
                           class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Official company communication inbox. Never auto-filled with Super Admin email.</span>
                </div>

                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Phone Number (Sri Lanka)</label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 font-mono text-xs">+94</span>
                        <input type="text"
                               name="phone"
                               value="{{ old('phone') }}"
                               placeholder="11 234 5678 or 077 123 4567"
                               class="w-full pl-12 pr-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    </div>
                    <span class="text-[11px] text-gray-500 mt-1 block">Main customer service or salon reception line (+94 or local 0XX format).</span>
                </div>

                <!-- Row 3: Registered Business Address (Full Width) -->
                <div class="md:col-span-2 min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Registered Business Address</label>
                    <input type="text"
                           name="address"
                           value="{{ old('address') }}"
                           placeholder="e.g. No. 45, Galle Road, Bambalapitiya"
                           class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Physical registered business address in Sri Lanka.</span>
                </div>

                <!-- Row 4: City | Province | District | Postal Code -->
                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">City / Town</label>
                    <input type="text"
                           name="city"
                           value="{{ old('city') }}"
                           placeholder="e.g. Colombo 04"
                           class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                </div>

                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Province</label>
                    <select name="province"
                            id="company-province-select"
                            onchange="updateDistrictOptions('company-province-select', 'company-district-select')"
                            class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                        <option value="">-- Select Province --</option>
                        @foreach($provinces as $prov)
                            <option value="{{ $prov }}" {{ old('province', 'Western') === $prov ? 'selected' : '' }}>{{ $prov }} Province</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">District</label>
                    <select name="district"
                            id="company-district-select"
                            class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                        <option value="">-- Select District --</option>
                        @foreach($allDistricts as $dist)
                            <option value="{{ $dist }}" {{ old('district', 'Colombo') === $dist ? 'selected' : '' }}>{{ $dist }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Postal Code</label>
                    <input type="text"
                           name="postal_code"
                           value="{{ old('postal_code') }}"
                           placeholder="e.g. 00400"
                           class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs font-mono">
                </div>

                <!-- Row 5: Enforced Sri Lankan Standards (Locked to prevent reverting) -->
                <div class="md:col-span-2 pt-2 border-t border-gray-100">
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-2">Automated Sri Lankan Regional Configuration</span>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg flex items-center justify-between">
                            <div>
                                <span class="text-[10px] uppercase font-bold text-gray-500 block">Operating Country</span>
                                <span class="text-xs font-bold text-gray-900 flex items-center gap-1.5 mt-0.5">
                                    <span>🇱🇰</span> Sri Lanka (LK)
                                </span>
                            </div>
                            <span class="text-[10px] bg-emerald-100 text-emerald-800 font-semibold px-2 py-0.5 rounded">Standard</span>
                            <input type="hidden" name="country" value="LK">
                        </div>

                        <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg flex items-center justify-between">
                            <div>
                                <span class="text-[10px] uppercase font-bold text-gray-500 block">Operating Currency</span>
                                <span class="text-xs font-bold text-gray-900 font-mono flex items-center gap-1 mt-0.5">
                                    LKR (Rs.)
                                </span>
                            </div>
                            <span class="text-[10px] bg-indigo-100 text-indigo-800 font-semibold px-2 py-0.5 rounded">LKR</span>
                            <input type="hidden" name="currency" value="LKR">
                        </div>

                        <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg flex items-center justify-between">
                            <div>
                                <span class="text-[10px] uppercase font-bold text-gray-500 block">Operating Timezone</span>
                                <span class="text-xs font-bold text-gray-900 font-mono mt-0.5 block">
                                    Asia/Colombo
                                </span>
                            </div>
                            <span class="text-[10px] bg-blue-100 text-blue-800 font-semibold px-2 py-0.5 rounded">UTC+05:30</span>
                            <input type="hidden" name="timezone" value="Asia/Colombo">
                        </div>
                    </div>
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
                    <p class="text-[11px] sm:text-xs text-gray-500 mt-0.5">Flagship operating location for appointments, staff, chairs, and POS terminal in Sri Lanka</p>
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
                           placeholder="e.g. Flagship Studio - Colombo 03"
                           oninput="document.getElementById('summary-branch-name').innerText = this.value || 'Main Flagship Branch';"
                           class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Every salon company starts with one default primary branch. Company Admins can add more branches later.</span>
                </div>

                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Address Line 1</label>
                    <input type="text"
                           name="branch_address"
                           value="{{ old('branch_address') }}"
                           placeholder="e.g. No. 45, Galle Road"
                           class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                </div>

                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Address Line 2 (Optional)</label>
                    <input type="text"
                           name="branch_address_line_2"
                           value="{{ old('branch_address_line_2') }}"
                           placeholder="e.g. 2nd Floor, West Wing"
                           class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                </div>

                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">City / Town</label>
                    <input type="text"
                           name="branch_city"
                           value="{{ old('branch_city') }}"
                           placeholder="e.g. Kollupitiya, Colombo 03"
                           class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                </div>

                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Branch Province</label>
                    <select name="branch_province"
                            id="branch-province-select"
                            onchange="updateDistrictOptions('branch-province-select', 'branch-district-select')"
                            class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                        <option value="">-- Select Province --</option>
                        @foreach($provinces as $prov)
                            <option value="{{ $prov }}" {{ old('branch_province', 'Western') === $prov ? 'selected' : '' }}>{{ $prov }} Province</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Branch District</label>
                    <select name="branch_district"
                            id="branch-district-select"
                            class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                        <option value="">-- Select District --</option>
                        @foreach($allDistricts as $dist)
                            <option value="{{ $dist }}" {{ old('branch_district', 'Colombo') === $dist ? 'selected' : '' }}>{{ $dist }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Branch Postal Code</label>
                    <input type="text"
                           name="branch_postal_code"
                           value="{{ old('branch_postal_code') }}"
                           placeholder="e.g. 00300"
                           class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs font-mono">
                </div>

                <div class="min-w-0 md:col-span-2">
                    <label class="block font-semibold text-gray-900 mb-1.5">Branch Contact Number</label>
                    <div class="relative max-w-md">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 font-mono text-xs">+94</span>
                        <input type="text"
                               name="branch_phone"
                               value="{{ old('branch_phone') }}"
                               placeholder="11 234 5678 or 077 123 4567"
                               class="w-full pl-12 pr-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    </div>
                    <span class="text-[11px] text-gray-500 mt-1 block">Dedicated contact telephone for this branch reception.</span>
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
                           placeholder="e.g. Nishani Perera"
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
                           placeholder="e.g. nishani@luminarystudio.lk"
                           oninput="document.getElementById('summary-admin-email').innerText = this.value || 'Pending entry...';"
                           class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Used for immediate login at /login.</span>
                </div>

                <!-- Row 2: Phone | Role -->
                <div class="min-w-0">
                    <label class="block font-semibold text-gray-900 mb-1.5">Administrator Mobile Number</label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 font-mono text-xs">+94</span>
                        <input type="text"
                               name="admin_phone"
                               value="{{ old('admin_phone') }}"
                               placeholder="77 123 4567 or 077 123 4567"
                               class="w-full pl-12 pr-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    </div>
                    <span class="text-[11px] text-gray-500 mt-1 block">Direct Sri Lankan mobile line (+94 or 07X mobile format).</span>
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

                <!-- Row 3: Password | Confirm Password -->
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
                    <span class="text-[11px] text-gray-500 mt-1 block">Must be at least 8 characters. Hashed using Laravel Bcrypt.</span>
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
                    <p class="text-[11px] sm:text-xs text-gray-500 mt-0.5">Verify Sri Lankan regional settings and administrator credentials before committing</p>
                </div>
                <span class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Final Verification</span>
            </div>

            <!-- Review Summary Card (Full Width) -->
            <div class="p-4 sm:p-5 mb-5 bg-gray-50 border border-gray-200 rounded-xl text-xs space-y-4 w-full">
                <div class="font-bold text-gray-900 flex items-center gap-2 pb-2.5 border-b border-gray-200">
                    <x-icon name="sparkles" class="w-4 h-4 text-navy shrink-0" />
                    <span>Sri Lankan Provisioning Summary</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                    <div class="p-3.5 bg-white border border-gray-200 rounded-lg space-y-1.5 shadow-2xs min-w-0">
                        <span class="text-gray-400 uppercase font-bold text-[10px] tracking-wider block">1. Company Information</span>
                        <div class="font-bold text-gray-900 text-sm truncate" id="summary-company-name">Pending entry...</div>
                        <div class="font-mono text-gray-500 text-[11px] truncate" id="summary-company-slug">slug: pending</div>
                        <div class="text-gray-600 text-[11px] truncate" id="summary-company-email">email: pending</div>
                        <div class="text-[11px] font-semibold text-emerald-700 flex items-center gap-1 mt-1">
                            <span>🇱🇰 Sri Lanka (LK) • LKR (Rs.)</span>
                        </div>
                    </div>
                    <div class="p-3.5 bg-white border border-gray-200 rounded-lg space-y-1.5 shadow-2xs min-w-0">
                        <span class="text-gray-400 uppercase font-bold text-[10px] tracking-wider block">2. Primary Branch</span>
                        <div class="font-bold text-gray-900 text-sm truncate" id="summary-branch-name">Main Flagship Branch</div>
                        <div class="text-gray-500 text-[11px]">Timezone: Asia/Colombo</div>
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
                    Once created, the Company Administrator can log in directly at <code class="font-mono bg-white px-1.5 py-0.5 rounded border border-emerald-200 text-emerald-900">/login</code> using the email and password entered above. All finances, appointments, and staff will default to Sri Lankan standards (LKR, Asia/Colombo, +94).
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
        const PROVINCES_MAP = @json($provincesAndDistricts);

        function updateDistrictOptions(provinceSelectId, districtSelectId) {
            const provSelect = document.getElementById(provinceSelectId);
            const distSelect = document.getElementById(districtSelectId);
            if (!provSelect || !distSelect) return;

            const selectedProv = provSelect.value;
            const currentDist = distSelect.value;

            distSelect.innerHTML = '<option value="">-- Select District --</option>';

            if (selectedProv && PROVINCES_MAP[selectedProv]) {
                PROVINCES_MAP[selectedProv].forEach(dist => {
                    const opt = document.createElement('option');
                    opt.value = dist;
                    opt.innerText = dist;
                    if (dist === currentDist) opt.selected = true;
                    distSelect.appendChild(opt);
                });
            } else {
                // If no province selected, show all districts
                Object.values(PROVINCES_MAP).flat().sort().forEach(dist => {
                    const opt = document.createElement('option');
                    opt.value = dist;
                    opt.innerText = dist;
                    if (dist === currentDist) opt.selected = true;
                    distSelect.appendChild(opt);
                });
            }
        }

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
