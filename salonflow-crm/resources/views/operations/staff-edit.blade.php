<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Edit Staff: {{ $staff->full_name }}</x-slot>

    <!-- Page Header with Breadcrumb -->
    <div class="mb-6">
        <div class="flex items-center gap-2 text-xs text-gray-500 mb-1">
            <a href="{{ route('operations.staff') }}" class="hover:text-indigo-600 transition-colors">Staff Management</a>
            <span>/</span>
            <span class="text-gray-900 font-medium">{{ $staff->full_name }}</span>
            <span>/</span>
            <span class="text-indigo-600 font-medium">Edit Details</span>
        </div>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 tracking-tight flex items-center gap-3">
                    <span>Edit Staff Details: {{ $staff->full_name }}</span>
                    @if($staff->is_active)
                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">Active</span>
                    @else
                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-gray-100 text-gray-700 border border-gray-200">Inactive</span>
                    @endif
                </h1>
                <p class="text-xs text-gray-500 mt-1">
                    Update personal profile, stylist level, branch access, service pricing overrides, and weekly roster.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('operations.staff') }}" class="btn-secondary text-xs">
                    ← Back to Staff List
                </a>
                <button type="submit" form="staff-edit-page-form" class="btn-primary text-xs">
                    <x-icon name="check" class="w-3.5 h-3.5" /> Save Changes
                </button>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-xs flex items-center justify-between">
            <div class="flex items-center gap-2">
                <x-icon name="check" class="w-4 h-4 text-emerald-600 shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">✕</button>
        </div>
    @endif

    @if($errors->any())
        <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg text-xs">
            <strong class="font-semibold block mb-1">Please fix the following validation errors:</strong>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Main Edit Form Container -->
    <div class="salon-card p-0 overflow-hidden mb-8 border border-gray-200 shadow-xs">
        <!-- Navigation Tabs -->
        <div class="bg-gray-50/75 border-b border-gray-200 px-6 pt-3 flex gap-2 overflow-x-auto text-xs font-semibold text-gray-600">
            <button type="button" onclick="switchPageTab('personal')" id="tab-btn-personal"
                    class="tab-btn pb-3 px-3 border-b-2 border-indigo-900 text-indigo-950 font-bold flex items-center gap-2 transition-all">
                <x-icon name="user" class="w-4 h-4" /> 1. Personal Info
            </button>
            <button type="button" onclick="switchPageTab('employment')" id="tab-btn-employment"
                    class="tab-btn pb-3 px-3 border-b-2 border-transparent text-gray-500 hover:text-gray-900 flex items-center gap-2 transition-all">
                <x-icon name="briefcase" class="w-4 h-4" /> 2. Employment & Branches
            </button>
            <button type="button" onclick="switchPageTab('services')" id="tab-btn-services"
                    class="tab-btn pb-3 px-3 border-b-2 border-transparent text-gray-500 hover:text-gray-900 flex items-center gap-2 transition-all">
                <x-icon name="sparkles" class="w-4 h-4" /> 3. Services & Pricing
            </button>
            <button type="button" onclick="switchPageTab('commission')" id="tab-btn-commission"
                    class="tab-btn pb-3 px-3 border-b-2 border-transparent text-gray-500 hover:text-gray-900 flex items-center gap-2 transition-all">
                <x-icon name="credit-card" class="w-4 h-4" /> 4. Salary & Commission
            </button>
            <button type="button" onclick="switchPageTab('schedule')" id="tab-btn-schedule"
                    class="tab-btn pb-3 px-3 border-b-2 border-transparent text-gray-500 hover:text-gray-900 flex items-center gap-2 transition-all">
                <x-icon name="clock" class="w-4 h-4" /> 5. Schedule & Shifts
            </button>
        </div>

        <form id="staff-edit-page-form" action="{{ route('operations.staff.update', $staff) }}" method="POST" class="p-6">
            @csrf
            @method('PUT')

            <!-- ============================================== -->
            <!-- TAB 1: PERSONAL INFORMATION -->
            <!-- ============================================== -->
            <div id="page-tab-content-personal" class="tab-content space-y-5">
                <div class="border-b border-gray-100 pb-3">
                    <h3 class="text-sm font-bold text-gray-900">Personal Information</h3>
                    <p class="text-xs text-gray-500">Contact coordinates, identity, and personal details</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">First Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="first_name" value="{{ old('first_name', $staff->first_name) }}"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2.5 focus:ring-2 focus:ring-navy focus:border-navy" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Last Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="last_name" value="{{ old('last_name', $staff->last_name) }}"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2.5 focus:ring-2 focus:ring-navy focus:border-navy" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Employee Code</label>
                        <input type="text" name="employee_code" value="{{ old('employee_code', $staff->employee_code) }}"
                               placeholder="e.g. EMP-001"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Email Address</label>
                        <input type="email" name="email" value="{{ old('email', $staff->email) }}"
                               placeholder="employee@salon.lk"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Mobile (+94)</label>
                        <input type="text" name="phone" value="{{ old('phone', $staff->phone) }}"
                               placeholder="077 123 4567 / +94 77 123 4567"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">NIC Number</label>
                        <input type="text" name="nic" value="{{ old('nic', $staff->nic) }}"
                               placeholder="199012345678 or 901234567V"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Address Line</label>
                    <input type="text" name="address" value="{{ old('address', $staff->address) }}"
                           placeholder="Residential address / Premises"
                           class="w-full text-xs border border-gray-300 rounded-lg p-2.5">
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">City / Town</label>
                        <input type="text" name="city" value="{{ old('city', $staff->city) }}"
                               placeholder="e.g. Colombo 03"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">District</label>
                        <input type="text" name="district" value="{{ old('district', $staff->district) }}"
                               placeholder="e.g. Colombo"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Province</label>
                        <input type="text" name="province" value="{{ old('province', $staff->province) }}"
                               placeholder="e.g. Western"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Postal Code</label>
                        <input type="text" name="postal_code" value="{{ old('postal_code', $staff->postal_code) }}"
                               placeholder="e.g. 00300"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Calendar Color Tag</label>
                        <div class="flex items-center gap-2">
                            <input type="color" name="color_code" value="{{ old('color_code', $staff->color_code ?: '#4F46E5') }}"
                                   class="h-9 w-14 rounded border border-gray-300 cursor-pointer p-0.5">
                            <span class="text-xs text-gray-500">Color used for staff appointments on calendar</span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Employment Status</label>
                        <div class="flex items-center gap-4 mt-2">
                            <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-medium text-gray-700">
                                <input type="radio" name="is_active" value="1" {{ old('is_active', $staff->is_active ? '1' : '0') == '1' ? 'checked' : '' }}
                                       class="text-indigo-900 focus:ring-navy">
                                <span class="text-emerald-700 font-semibold">Active (On Duty / Available)</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-medium text-gray-700">
                                <input type="radio" name="is_active" value="0" {{ old('is_active', $staff->is_active ? '1' : '0') == '0' ? 'checked' : '' }}
                                       class="text-rose-600 focus:ring-rose-500">
                                <span class="text-rose-700 font-semibold">Inactive (Deactivated / Off Duty)</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Bio / Notes</label>
                    <textarea name="bio" rows="2" placeholder="Specialties, experience, background, certifications..."
                              class="w-full text-xs border border-gray-300 rounded-lg p-2.5">{{ old('bio', $staff->bio) }}</textarea>
                </div>
            </div>

            <!-- ============================================== -->
            <!-- TAB 2: EMPLOYMENT & BRANCHES -->
            <!-- ============================================== -->
            <div id="page-tab-content-employment" class="tab-content hidden space-y-5">
                <div class="border-b border-gray-100 pb-3">
                    <h3 class="text-sm font-bold text-gray-900">Employment Details & Branch Allocation</h3>
                    <p class="text-xs text-gray-500">Job position, stylist tier, employment contract type, joining date and branch assignments</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Job Position</label>
                        <select name="job_position_id" id="page-job-position-select" onchange="onJobPositionSelected(this)"
                                class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="">-- No Position Assigned --</option>
                            @foreach($jobPositions as $pos)
                                <option value="{{ $pos->id }}"
                                        data-name="{{ $pos->name }}"
                                        data-method="{{ $pos->default_salary_method }}"
                                        data-salary="{{ $pos->default_basic_salary }}"
                                        data-comm-enabled="{{ $pos->commission_enabled ? '1' : '0' }}"
                                        data-comm-rate="{{ $pos->default_commission_rate }}"
                                        data-comm-basis="{{ $pos->commission_basis }}"
                                        data-ot-eligible="{{ $pos->overtime_eligible ? '1' : '0' }}"
                                        {{ old('job_position_id', $staff->job_position_id) == $pos->id ? 'selected' : '' }}>
                                    {{ $pos->name }} ({{ $pos->department }})
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-gray-400 mt-1">
                            Inherits salary defaults.
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Job Title / Designation <span class="text-rose-500">*</span></label>
                        <input type="text" id="page-job-title" name="job_title" value="{{ old('job_title', $staff->job_title) }}"
                               placeholder="e.g. Senior Hair Stylist"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2.5" required>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Stylist Level</label>
                        <select name="stylist_level_id" id="page-stylist-level-select" onchange="onStylistLevelChanged(this)"
                                class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="">-- No Stylist Level (Standard) --</option>
                            @foreach($stylistLevels as $lvl)
                                <option value="{{ $lvl['id'] }}" data-name="{{ $lvl['name'] }}" data-premium="{{ $lvl['default_premium'] }}"
                                        {{ old('stylist_level_id', $staff->stylist_level_id) == $lvl['id'] ? 'selected' : '' }}>
                                    {{ $lvl['name'] }} (+{{ format_currency($lvl['default_premium']) }} default)
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-gray-400 mt-1" id="level-info-note">
                            Affects automatic stylist surcharge in POS.
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Employment Type</label>
                        <select name="employment_type" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            @foreach(['Full-Time', 'Part-Time', 'Contract', 'Booth Renter', 'Commission-Only', 'Apprentice'] as $type)
                                <option value="{{ $type }}" {{ old('employment_type', $staff->employment_type) === $type ? 'selected' : '' }}>
                                    {{ $type }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Joining Date</label>
                        <input type="date" name="joining_date"
                               value="{{ old('joining_date', $staff->joining_date ?: ($staff->created_at ? $staff->created_at->format('Y-m-d') : date('Y-m-d'))) }}"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Working Status</label>
                        <select name="working_status" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            @foreach(['Active', 'On Duty', 'Off Duty', 'On Leave', 'Break', 'Deactivated'] as $st)
                                <option value="{{ $st }}" {{ old('working_status', $staff->working_status) === $st ? 'selected' : '' }}>
                                    {{ $st }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Assigned Branches & Primary Branch -->
                <div class="p-4 bg-gray-50 rounded-xl border border-gray-200 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="text-xs font-bold text-gray-900">Assigned Salon Branches</h4>
                            <p class="text-[11px] text-gray-500">Employee will only appear on POS terminals and roster for authorized branches</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        @php
                            $assignedBranchIds = $staff->branches->pluck('id')->toArray();
                            $primaryBranchId = $staff->branches->where('pivot.is_primary', 1)->first()?->id ?? ($staff->branches->first()?->id ?? 1);
                        @endphp
                        @foreach($branches as $b)
                            @php
                                $isAssigned = in_array($b['id'], old('branches', $assignedBranchIds));
                                $isPrimary = old('primary_branch_id', $primaryBranchId) == $b['id'];
                            @endphp
                            <div class="p-3 bg-white rounded-lg border border-gray-200 flex flex-col justify-between">
                                <label class="flex items-start gap-2.5 cursor-pointer">
                                    <input type="checkbox" name="branches[]" value="{{ $b['id'] }}"
                                           class="branch-check mt-0.5 text-indigo-900 focus:ring-navy rounded"
                                           {{ $isAssigned ? 'checked' : '' }}
                                           onchange="syncPrimaryBranchOptions()">
                                    <div>
                                        <p class="text-xs font-semibold text-gray-900">{{ $b['name'] }}</p>
                                        <span class="text-[10px] text-gray-400 font-mono">{{ $b['code'] ?? 'BR-'.$b['id'] }}</span>
                                    </div>
                                </label>
                                <div class="mt-2 pt-2 border-t border-gray-100 flex items-center justify-between">
                                    <span class="text-[10px] text-gray-400">Primary Location:</span>
                                    <label class="inline-flex items-center gap-1 cursor-pointer">
                                        <input type="radio" name="primary_branch_id" value="{{ $b['id'] }}"
                                               {{ $isPrimary ? 'checked' : '' }}
                                               class="primary-branch-radio text-indigo-900 focus:ring-navy">
                                        <span class="text-[11px] text-gray-600 font-medium">Primary</span>
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- ============================================== -->
            <!-- TAB 3: SERVICES & PRICING -->
            <!-- ============================================== -->
            <div id="page-tab-content-services" class="tab-content hidden space-y-4">
                <div class="border-b border-gray-100 pb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Service Qualifications & Custom Pricing</h3>
                        <p class="text-xs text-gray-500">Configure services the employee can perform, staff-specific pricing, and duration adjustments</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="selectAllServices(true)" class="btn-secondary text-[11px] px-2 py-1">Select All</button>
                        <button type="button" onclick="selectAllServices(false)" class="btn-secondary text-[11px] px-2 py-1">Deselect All</button>
                    </div>
                </div>

                <!-- Search Filter Box -->
                <div class="relative">
                    <x-icon name="search" class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" />
                    <input type="text" id="service-search-input" oninput="filterServicesTable(this.value)"
                           placeholder="Filter services by name or category..."
                           class="w-full pl-9 pr-3 py-2 text-xs border border-gray-300 rounded-lg">
                </div>

                @php
                    $assignedServices = $staff->services->keyBy('id');
                    $servicePriceRules = $staff->priceRules->keyBy('service_id');
                @endphp

                <!-- Service Assignment Table -->
                <div class="overflow-x-auto border border-gray-200 rounded-xl">
                    <table class="w-full text-left text-xs" id="services-assignment-table">
                        <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 font-semibold">
                            <tr>
                                <th class="p-3 w-12 text-center">Qualified</th>
                                <th class="p-3">Service Name</th>
                                <th class="p-3">Category</th>
                                <th class="p-3">Base Price</th>
                                <th class="p-3">Staff Price Override (Rs.)</th>
                                <th class="p-3">Duration Adjust (mins)</th>
                                <th class="p-3">Service Premium (Rs.)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach($services as $svc)
                                @php
                                    $svcId = $svc['id'];
                                    $isAssigned = $assignedServices->has($svcId);
                                    $pivot = $isAssigned ? $assignedServices->get($svcId)->pivot : null;
                                    $customPrice = $pivot?->custom_price;
                                    $customDuration = $pivot?->custom_duration_minutes;
                                    $rule = $servicePriceRules->get($svcId);
                                    $premiumOverride = $rule?->premium_override;
                                @endphp
                                <tr class="hover:bg-gray-50/75 transition-colors service-row" data-name="{{ strtolower($svc['name']) }}" data-category="{{ strtolower($svc['category'] ?? '') }}">
                                    <td class="p-3 text-center">
                                        <input type="checkbox" name="services[]" value="{{ $svcId }}"
                                               class="service-checkbox text-indigo-900 focus:ring-navy rounded"
                                               {{ $isAssigned ? 'checked' : '' }}>
                                    </td>
                                    <td class="p-3 font-semibold text-gray-900">
                                        {{ $svc['name'] }}
                                    </td>
                                    <td class="p-3 text-gray-500">
                                        {{ $svc['category'] ?? 'General' }}
                                    </td>
                                    <td class="p-3 font-mono text-gray-600">
                                        @currency($svc['price'])
                                    </td>
                                    <td class="p-3">
                                        <input type="number" step="0.01" min="0"
                                               name="service_prices[{{ $svcId }}]"
                                               value="{{ $customPrice !== null ? $customPrice : '' }}"
                                               placeholder="Base ({{ format_currency($svc['price']) }})"
                                               class="w-28 text-xs border border-gray-300 rounded p-1 font-mono">
                                    </td>
                                    <td class="p-3">
                                        <input type="number" min="5" step="5"
                                               name="service_durations[{{ $svcId }}]"
                                               value="{{ $customDuration !== null ? $customDuration : '' }}"
                                               placeholder="{{ $svc['duration'] ?? 30 }} mins"
                                               class="w-24 text-xs border border-gray-300 rounded p-1 font-mono">
                                    </td>
                                    <td class="p-3">
                                        <input type="number" step="0.01" min="0"
                                               name="service_premiums[{{ $svcId }}]"
                                               value="{{ $premiumOverride !== null ? $premiumOverride : '' }}"
                                               placeholder="+Rs. 0.00"
                                               class="w-24 text-xs border border-gray-300 rounded p-1 font-mono">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ============================================== -->
            <!-- TAB 4: SALARY, COMMISSION & STATUTORY PAYROLL -->
            <!-- ============================================== -->
            <div id="page-tab-content-commission" class="tab-content hidden space-y-5">
                <div class="border-b border-gray-100 pb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Salary Structure, Remuneration & Commission Settings</h3>
                        <p class="text-xs text-gray-500">Configure basic salary, commission payment method, overtime rules and Sri Lankan statutory contributions</p>
                    </div>
                    <div>
                        @if($effectiveCompensation['source'] === 'employee_policy')
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                <span class="w-2 h-2 rounded-full bg-indigo-500 animate-pulse"></span>
                                Individual Employee Override Active
                            </span>
                        @elseif($effectiveCompensation['source'] === 'job_position_default')
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                Inheriting from Position: {{ $effectiveCompensation['job_position_name'] ?? 'Assigned Position' }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                Using Company Finance Defaults
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Priority Hierarchy Info Banner -->
                <div class="p-3.5 bg-blue-50/70 border border-blue-200/80 rounded-xl text-xs text-blue-900 flex items-start gap-3">
                    <x-icon name="information-circle" class="w-4 h-4 text-blue-600 shrink-0 mt-0.5" />
                    <div class="space-y-1">
                        <strong class="font-semibold block">Compensation Policy Resolution Priority</strong>
                        <p class="text-[11px] text-blue-800 leading-relaxed">
                            <strong>1. Employee Policy:</strong> Values saved here will override job position defaults specifically for this staff member.<br>
                            <strong>2. Job Position Default:</strong> If left empty, salary & commission fall back to the selected Employee Job Position.<br>
                            <strong>3. Company Default:</strong> If neither is configured, fallback to company-wide settings in <em>Finance Rules</em>.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Basic Salary & Payment Method Box -->
                    <div class="p-5 bg-white rounded-xl border border-gray-200 shadow-xs space-y-4">
                        <div class="flex items-center gap-2 text-navy font-bold text-xs border-b border-gray-100 pb-2">
                            <x-icon name="banknotes" class="w-4 h-4 text-indigo-700" />
                            <span>Salary Payment Structure</span>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Salary Payment Method <span class="text-rose-500">*</span></label>
                            <select name="salary_method" id="comp-salary-method" onchange="onSalaryMethodChanged(this.value)"
                                    class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white font-medium">
                                <option value="fixed_salary" {{ old('salary_method', $effectiveCompensation['salary_method']) === 'fixed_salary' ? 'selected' : '' }}>
                                    Method 1 — Fixed Salary (Configured Monthly Base)
                                </option>
                                <option value="commission_only" {{ old('salary_method', $effectiveCompensation['salary_method']) === 'commission_only' ? 'selected' : '' }}>
                                    Method 2 — Commission Only (Pure Performance Basis)
                                </option>
                                <option value="basic_plus_commission" {{ old('salary_method', $effectiveCompensation['salary_method']) === 'basic_plus_commission' ? 'selected' : '' }}>
                                    Method 3 — Basic Salary + Commission (Hybrid Model)
                                </option>
                            </select>
                        </div>

                        <div id="salary-input-container">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Monthly Basic Salary (LKR) <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <span class="absolute left-3 top-2.5 text-xs font-bold text-gray-400">Rs.</span>
                                <input type="number" step="0.01" min="0" name="basic_salary" id="comp-basic-salary"
                                       value="{{ old('basic_salary', $effectiveCompensation['basic_salary'] ?? 0.00) }}"
                                       placeholder="e.g. 100000.00"
                                       class="w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono pl-9 font-semibold">
                            </div>
                            <span class="text-[11px] text-gray-400 block mt-1">Contracted monthly basic rate before allowances & deductions.</span>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Fixed Monthly Allowance / Attendance Bonus (LKR)</label>
                            <div class="relative">
                                <span class="absolute left-3 top-2.5 text-xs font-bold text-gray-400">Rs.</span>
                                <input type="number" step="0.01" min="0" name="monthly_allowance" id="comp-monthly-allowance"
                                       value="{{ old('monthly_allowance', $effectiveCompensation['monthly_allowance'] ?? 0.00) }}"
                                       placeholder="0.00"
                                       class="w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono pl-9">
                            </div>
                            <span class="text-[11px] text-gray-400 block mt-1">Transport, grooming, or fixed monthly attendance stipend.</span>
                        </div>

                        <div class="grid grid-cols-2 gap-3 pt-2 border-t border-gray-100">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Effective Date</label>
                                <input type="date" name="effective_date"
                                       value="{{ old('effective_date', $effectiveCompensation['effective_date'] ?? date('Y-m-d')) }}"
                                       class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Payroll Status</label>
                                <div class="p-2 bg-gray-50 rounded-lg border border-gray-200 text-xs font-semibold text-emerald-700 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Active Policy
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Commission Configuration Box -->
                    <div class="p-5 bg-emerald-50/40 rounded-xl border border-emerald-200/80 space-y-4">
                        <div class="flex items-center justify-between border-b border-emerald-200/60 pb-2">
                            <div class="flex items-center gap-2 text-emerald-900 font-bold text-xs">
                                <x-icon name="credit-card" class="w-4 h-4 text-emerald-700" />
                                <span>Commission Model & Calculation Basis</span>
                            </div>
                            <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-emerald-800">
                                <input type="checkbox" name="commission_enabled" id="comp-comm-enabled" value="1"
                                       {{ old('commission_enabled', $effectiveCompensation['commission_enabled']) ? 'checked' : '' }}
                                       class="text-emerald-700 focus:ring-emerald-600 rounded" onchange="toggleCommissionFields(this.checked)">
                                <span>Commission Enabled</span>
                            </label>
                        </div>

                        <div id="commission-fields-container" class="space-y-3 {{ old('commission_enabled', $effectiveCompensation['commission_enabled']) ? '' : 'opacity-40 pointer-events-none' }}">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Commission Calculation Basis</label>
                                <select name="commission_basis" id="comp-comm-basis" onchange="onCommissionBasisChanged(this.value)"
                                        class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                                    <option value="personal_service" {{ old('commission_basis', $effectiveCompensation['commission_basis']) === 'personal_service' ? 'selected' : '' }}>
                                        A. Personal Service Commission (Completed services performed)
                                    </option>
                                    <option value="personal_product" {{ old('commission_basis', $effectiveCompensation['commission_basis']) === 'personal_product' ? 'selected' : '' }}>
                                        B. Personal Product Sales (Retail cosmetics & care items)
                                    </option>
                                    <option value="branch_sales" {{ old('commission_basis', $effectiveCompensation['commission_basis']) === 'branch_sales' ? 'selected' : '' }}>
                                        C. Branch Sales Commission (Configured branch revenue share)
                                    </option>
                                    <option value="fixed_per_service" {{ old('commission_basis', $effectiveCompensation['commission_basis']) === 'fixed_per_service' ? 'selected' : '' }}>
                                        D. Fixed Commission Per Service (Flat LKR payout per job)
                                    </option>
                                    <option value="tiered" {{ old('commission_basis', $effectiveCompensation['commission_basis']) === 'tiered' ? 'selected' : '' }}>
                                        E. Tiered Commission (Progressive volume scale)
                                    </option>
                                </select>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" id="comm-percentage-row">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Commission Rate (%)</label>
                                    <div class="relative">
                                        <input type="number" step="0.25" min="0" max="100" name="commission_rate" id="comp-comm-rate"
                                               value="{{ old('commission_rate', $effectiveCompensation['commission_rate'] ?? 20) }}"
                                               class="w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono pr-8 font-semibold">
                                        <span class="absolute right-3 top-2.5 text-xs font-bold text-gray-400">%</span>
                                    </div>
                                    <span class="text-[10px] text-gray-400 mt-0.5 block">Applied to eligible revenue.</span>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Fixed Per Service (Rs.)</label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-2.5 text-xs font-bold text-gray-400">Rs.</span>
                                        <input type="number" step="0.50" min="0" name="commission_amount" id="comp-comm-fixed"
                                               value="{{ old('commission_amount', $staff->commission_amount ?? 0) }}"
                                               placeholder="0.00"
                                               class="w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono pl-9">
                                    </div>
                                    <span class="text-[10px] text-gray-400 mt-0.5 block">Used when Method D is selected.</span>
                                </div>
                            </div>

                            <!-- Tiered explanation info -->
                            <div id="tiered-info-box" class="hidden p-3 bg-white rounded-lg border border-emerald-200 text-[11px] text-gray-600 space-y-1">
                                <strong class="font-semibold text-emerald-900 block">Sri Lankan Tiered Volume Scale:</strong>
                                <p>• Rs. 0 – 100,000: Base Rate (e.g. 10%)</p>
                                <p>• Rs. 100,001 – 250,000: Mid Tier (+5% incentive)</p>
                                <p>• Above Rs. 250,000: High Performer (+10% incentive)</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Overtime & Sri Lankan Statutory Rules -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Overtime Configuration -->
                    <div class="p-5 bg-white rounded-xl border border-gray-200 shadow-xs space-y-3">
                        <div class="flex items-center gap-2 text-navy font-bold text-xs border-b border-gray-100 pb-2">
                            <x-icon name="clock" class="w-4 h-4 text-indigo-700" />
                            <span>Overtime & Premium Hours</span>
                        </div>

                        <div class="flex items-center justify-between">
                            <div>
                                <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-gray-800">
                                    <input type="checkbox" name="overtime_eligible" id="comp-ot-eligible" value="1"
                                           {{ old('overtime_eligible', $effectiveCompensation['overtime_eligible']) ? 'checked' : '' }}
                                           class="text-indigo-900 focus:ring-navy rounded" onchange="toggleOtFields(this.checked)">
                                    <span>Overtime Compensation Eligible</span>
                                </label>
                                <p class="text-[11px] text-gray-400 mt-0.5">Authorizes overtime pay during holiday rushes and extended shifts.</p>
                            </div>
                        </div>

                        <div id="ot-fields-container" class="grid grid-cols-2 gap-3 pt-2 {{ old('overtime_eligible', $effectiveCompensation['overtime_eligible']) ? '' : 'opacity-40 pointer-events-none' }}">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Hourly Overtime Rate (Rs.)</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-2.5 text-xs font-bold text-gray-400">Rs.</span>
                                    <input type="number" step="0.01" min="0" name="overtime_rate" id="comp-ot-rate"
                                           value="{{ old('overtime_rate', $effectiveCompensation['overtime_rate'] ?? 0.00) }}"
                                           placeholder="Auto (1.5x)"
                                           class="w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono pl-9">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Overtime Multiplier</label>
                                <input type="number" step="0.1" min="1.0" max="3.0" name="overtime_multiplier" id="comp-ot-multiplier"
                                       value="{{ old('overtime_multiplier', $effectiveCompensation['overtime_multiplier'] ?? 1.5) }}"
                                       class="w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono">
                            </div>
                        </div>
                    </div>

                    <!-- Sri Lankan Statutory (EPF / ETF) Box -->
                    <div class="p-5 bg-amber-50/40 rounded-xl border border-amber-200/80 space-y-3">
                        <div class="flex items-center gap-2 text-amber-950 font-bold text-xs border-b border-amber-200/60 pb-2">
                            <x-icon name="shield-check" class="w-4 h-4 text-amber-700" />
                            <span>Sri Lankan Statutory Remuneration (EPF / ETF)</span>
                        </div>

                        <div class="space-y-2">
                            <label class="flex items-start gap-2.5 cursor-pointer">
                                <input type="checkbox" name="epf_eligible" value="1"
                                       {{ old('epf_eligible', $effectiveCompensation['epf_eligible']) ? 'checked' : '' }}
                                       class="mt-0.5 text-indigo-900 focus:ring-navy rounded">
                                <div>
                                    <span class="text-xs font-semibold text-gray-900">EPF Eligible (Employees' Provident Fund)</span>
                                    <p class="text-[11px] text-gray-500">Statutory 8% employee deduction & 12% employer contribution calculated on monthly basic pay.</p>
                                </div>
                            </label>

                            <label class="flex items-start gap-2.5 cursor-pointer pt-2 border-t border-amber-100">
                                <input type="checkbox" name="etf_eligible" value="1"
                                       {{ old('etf_eligible', $effectiveCompensation['etf_eligible']) ? 'checked' : '' }}
                                       class="mt-0.5 text-indigo-900 focus:ring-navy rounded">
                                <div>
                                    <span class="text-xs font-semibold text-gray-900">ETF Eligible (Employees' Trust Fund)</span>
                                    <p class="text-[11px] text-gray-500">Statutory 3% employer contribution (remitted to ETF Board, not deducted from net pay).</p>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Stylist Premiums Box & Confidential Notes -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Stylist Premiums Box -->
                    <div class="p-5 bg-indigo-50/50 rounded-xl border border-indigo-200/80 space-y-4">
                        <div class="flex items-center gap-2 text-indigo-950 font-bold text-xs">
                            <x-icon name="sparkles" class="w-4 h-4 text-indigo-700" />
                            <span>Stylist Level & Individual Premiums</span>
                        </div>

                        <div class="p-3 bg-white rounded-lg border border-indigo-100 text-xs space-y-1">
                            <div class="flex justify-between">
                                <span class="text-gray-500">Selected Stylist Level:</span>
                                <strong id="summary-level-name" class="text-indigo-900 font-semibold">{{ $staff->stylistLevel?->name ?? 'Standard Stylist' }}</strong>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Level Default Premium:</span>
                                <strong id="summary-level-premium" class="font-mono text-emerald-700 font-semibold">+@currency($staff->stylistLevel?->default_premium ?? 0)</strong>
                            </div>
                            <p class="text-[11px] text-gray-400 pt-1 border-t border-gray-100">
                                This surcharge is dynamically added to service checkouts in POS when clients select this stylist.
                            </p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">
                                Individual Stylist Premium Override (Rs.)
                            </label>
                            <div class="relative">
                                <span class="absolute left-3 top-2.5 text-xs font-bold text-gray-400">Rs.</span>
                                <input type="number" step="0.50" min="0" name="individual_premium" id="individual-premium-input"
                                       value="{{ old('individual_premium', $staff->individual_premium) }}"
                                       class="w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono pl-9"
                                       placeholder="0.00">
                            </div>
                            <span class="text-[11px] text-gray-400 block mt-1">
                                Leave 0.00 to use Stylist Level Default. Any positive amount overrides the level default.
                            </span>
                        </div>
                    </div>

                    <!-- Confidential Payroll Notes -->
                    <div class="p-5 bg-white rounded-xl border border-gray-200 shadow-xs space-y-3">
                        <div class="flex items-center gap-2 text-navy font-bold text-xs border-b border-gray-100 pb-2">
                            <x-icon name="lock-closed" class="w-4 h-4 text-indigo-700" />
                            <span>Confidential Compensation Notes & Terms</span>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Private Remuneration Notes</label>
                            <textarea name="compensation_notes" rows="4"
                                      placeholder="Agreed probation salary, appraisal milestones, performance tier terms or annual review notes..."
                                      class="w-full text-xs border border-gray-300 rounded-lg p-2.5">{{ old('compensation_notes', $effectiveCompensation['notes'] ?? '') }}</textarea>
                            <span class="text-[11px] text-gray-400 mt-1 block">Only visible to authorized Salon Owners and Finance Admins.</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ============================================== -->
            <!-- TAB 5: SCHEDULE & ROSTER -->
            <!-- ============================================== -->
            <div id="page-tab-content-schedule" class="tab-content hidden space-y-5">
                <div class="border-b border-gray-100 pb-3 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Weekly Standard Working Shifts</h3>
                        <p class="text-xs text-gray-500">Define roster hours, break times, and on-duty availability for booking engine</p>
                    </div>
                </div>

                @php
                    $schedulesByDay = $staff->schedules->keyBy('day_of_week');
                    $daysOfWeek = [
                        1 => 'Monday',
                        2 => 'Tuesday',
                        3 => 'Wednesday',
                        4 => 'Thursday',
                        5 => 'Friday',
                        6 => 'Saturday',
                        0 => 'Sunday'
                    ];
                @endphp

                <div class="space-y-2">
                    @foreach($daysOfWeek as $dayNum => $dayName)
                        @php
                            $daySched = $schedulesByDay->get($dayNum);
                            $isWorking = $daySched ? (bool)$daySched->is_working : ($dayNum >= 1 && $dayNum <= 5);
                            $startTime = $daySched && $daySched->start_time ? substr($daySched->start_time, 0, 5) : '09:00';
                            $endTime = $daySched && $daySched->end_time ? substr($daySched->end_time, 0, 5) : '17:30';
                            $breakStart = $daySched && $daySched->break_start ? substr($daySched->break_start, 0, 5) : '13:00';
                            $breakEnd = $daySched && $daySched->break_end ? substr($daySched->break_end, 0, 5) : '14:00';
                            $breakMin = $daySched ? (int)$daySched->break_minutes : 60;
                        @endphp
                        <div class="p-3 bg-gray-50 rounded-lg border border-gray-200 flex flex-col md:flex-row md:items-center justify-between gap-3 text-xs">
                            <div class="flex items-center gap-3 w-40">
                                <label class="inline-flex items-center gap-2 cursor-pointer font-semibold text-gray-900">
                                    <input type="checkbox" name="schedules[{{ $dayNum }}][is_working]" value="1"
                                           {{ $isWorking ? 'checked' : '' }}
                                           class="text-indigo-900 focus:ring-navy rounded schedule-toggle"
                                           data-day="{{ $dayNum }}"
                                           onchange="toggleDayInputs(this, {{ $dayNum }})">
                                    <span>{{ $dayName }}</span>
                                </label>
                            </div>

                            <div id="day-times-{{ $dayNum }}" class="flex-1 flex flex-wrap items-center gap-3 {{ $isWorking ? '' : 'opacity-40 pointer-events-none' }}">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-gray-500 text-[11px]">Shift:</span>
                                    <input type="time" name="schedules[{{ $dayNum }}][start_time]" value="{{ $startTime }}"
                                           class="text-xs border border-gray-300 rounded p-1 font-mono">
                                    <span class="text-gray-400">to</span>
                                    <input type="time" name="schedules[{{ $dayNum }}][end_time]" value="{{ $endTime }}"
                                           class="text-xs border border-gray-300 rounded p-1 font-mono">
                                </div>

                                <div class="flex items-center gap-1.5 pl-2 border-l border-gray-300">
                                    <span class="text-gray-500 text-[11px]">Break:</span>
                                    <input type="time" name="schedules[{{ $dayNum }}][break_start]" value="{{ $breakStart }}"
                                           class="text-xs border border-gray-300 rounded p-1 font-mono">
                                    <span class="text-gray-400">-</span>
                                    <input type="time" name="schedules[{{ $dayNum }}][break_end]" value="{{ $breakEnd }}"
                                           class="text-xs border border-gray-300 rounded p-1 font-mono">
                                </div>
                            </div>

                            <div class="text-[11px] font-mono text-gray-500 text-right w-24" id="status-label-{{ $dayNum }}">
                                {{ $isWorking ? 'Scheduled' : 'Off Duty' }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Form Action Footer -->
            <div class="mt-8 pt-4 border-t border-gray-200 flex items-center justify-between">
                <a href="{{ route('operations.staff') }}" class="btn-secondary text-xs">
                    Cancel & Return
                </a>
                <div class="flex items-center gap-3">
                    <button type="submit" class="btn-primary text-xs">
                        <x-icon name="check" class="w-3.5 h-3.5" /> Save Staff Changes
                    </button>
                </div>
            </div>
        </form>
    </div>

    @push('scripts')
    <script>
        function switchPageTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(c => c.classList.add('hidden'));
            document.querySelectorAll('.tab-btn').forEach(b => {
                b.classList.remove('border-indigo-900', 'text-indigo-950', 'font-bold');
                b.classList.add('border-transparent', 'text-gray-500');
            });

            const content = document.getElementById(`page-tab-content-${tabName}`);
            const btn = document.getElementById(`tab-btn-${tabName}`);

            if (content) content.classList.remove('hidden');
            if (btn) {
                btn.classList.add('border-indigo-900', 'text-indigo-950', 'font-bold');
                btn.classList.remove('border-transparent', 'text-gray-500');
            }
        }

        function onJobPositionSelected(selectEl) {
            const opt = selectEl.options[selectEl.selectedIndex];
            if (!opt || !opt.value) return;

            const name = opt.getAttribute('data-name');
            const method = opt.getAttribute('data-method');
            const salary = opt.getAttribute('data-salary');
            const commEnabled = opt.getAttribute('data-comm-enabled') === '1';
            const commRate = opt.getAttribute('data-comm-rate');
            const commBasis = opt.getAttribute('data-comm-basis');
            const otEligible = opt.getAttribute('data-ot-eligible') === '1';

            // Auto fill job title if empty or default
            const jobTitleInput = document.getElementById('page-job-title');
            if (jobTitleInput && (!jobTitleInput.value || jobTitleInput.value.trim() === 'Staff Member' || jobTitleInput.value.trim() === 'Stylist')) {
                jobTitleInput.value = name;
            }

            // Sync salary method & defaults into Tab 4
            const methodSelect = document.getElementById('comp-salary-method');
            if (methodSelect && method) {
                methodSelect.value = method;
                onSalaryMethodChanged(method);
            }

            const salaryInput = document.getElementById('comp-basic-salary');
            if (salaryInput && salary !== null && salary !== '') {
                salaryInput.value = parseFloat(salary).toFixed(2);
            }

            const commCheckbox = document.getElementById('comp-comm-enabled');
            if (commCheckbox) {
                commCheckbox.checked = commEnabled;
                toggleCommissionFields(commEnabled);
            }

            const commRateInput = document.getElementById('comp-comm-rate');
            if (commRateInput && commRate !== null && commRate !== '') {
                commRateInput.value = parseFloat(commRate).toFixed(2);
            }

            const commBasisSelect = document.getElementById('comp-comm-basis');
            if (commBasisSelect && commBasis) {
                commBasisSelect.value = commBasis;
                onCommissionBasisChanged(commBasis);
            }

            const otCheckbox = document.getElementById('comp-ot-eligible');
            if (otCheckbox) {
                otCheckbox.checked = otEligible;
                toggleOtFields(otEligible);
            }
        }

        function onSalaryMethodChanged(method) {
            const salaryContainer = document.getElementById('salary-input-container');
            const basicSalaryInput = document.getElementById('comp-basic-salary');
            if (method === 'commission_only') {
                if (basicSalaryInput) basicSalaryInput.value = '0.00';
                salaryContainer?.classList.add('opacity-40');
            } else {
                salaryContainer?.classList.remove('opacity-40');
            }
        }

        function toggleCommissionFields(enabled) {
            const container = document.getElementById('commission-fields-container');
            if (container) {
                container.classList.toggle('opacity-40', !enabled);
                container.classList.toggle('pointer-events-none', !enabled);
            }
        }

        function onCommissionBasisChanged(basis) {
            const tieredBox = document.getElementById('tiered-info-box');
            if (tieredBox) {
                tieredBox.classList.toggle('hidden', basis !== 'tiered');
            }
        }

        function toggleOtFields(enabled) {
            const container = document.getElementById('ot-fields-container');
            if (container) {
                container.classList.toggle('opacity-40', !enabled);
                container.classList.toggle('pointer-events-none', !enabled);
            }
        }

        function toggleCommInputs() {
            const isPercent = document.querySelector('input[name="commission_type"]:checked')?.value === 'percentage';
            document.getElementById('comm-percent-box')?.classList.toggle('hidden', !isPercent);
            document.getElementById('comm-fixed-box')?.classList.toggle('hidden', isPercent);
        }

        function toggleDayInputs(cb, day) {
            const container = document.getElementById(`day-times-${day}`);
            const label = document.getElementById(`status-label-${day}`);
            if (container) {
                container.classList.toggle('opacity-40', !cb.checked);
                container.classList.toggle('pointer-events-none', !cb.checked);
            }
            if (label) {
                label.innerText = cb.checked ? 'Scheduled' : 'Off Duty';
            }
        }

        function filterServicesTable(query) {
            const lower = query.toLowerCase().trim();
            document.querySelectorAll('#services-assignment-table tbody tr').forEach(row => {
                const name = row.getAttribute('data-name') || '';
                const cat = row.getAttribute('data-category') || '';
                if (!lower || name.includes(lower) || cat.includes(lower)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        function selectAllServices(select) {
            document.querySelectorAll('.service-checkbox').forEach(cb => {
                cb.checked = select;
            });
        }

        function onStylistLevelChanged(selectEl) {
            const opt = selectEl.options[selectEl.selectedIndex];
            const name = opt ? opt.getAttribute('data-name') : 'Standard Stylist';
            const premium = opt ? parseFloat(opt.getAttribute('data-premium') || 0) : 0;

            const nameEl = document.getElementById('summary-level-name');
            const premEl = document.getElementById('summary-level-premium');
            const jobTitleInput = document.getElementById('page-job-title');

            if (nameEl) nameEl.innerText = name || 'Standard Stylist';
            if (premEl) premEl.innerText = '+ Rs. ' + premium.toFixed(2);
            if (jobTitleInput && opt.value && (!jobTitleInput.value || jobTitleInput.value.includes('Stylist'))) {
                jobTitleInput.value = name;
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            toggleCommInputs();
            const basis = document.getElementById('comp-comm-basis')?.value;
            if (basis) onCommissionBasisChanged(basis);
        });
    </script>
    @endpush
</x-layouts.app>
