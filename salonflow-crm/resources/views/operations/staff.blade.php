<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Staff Management & Roster</x-slot>

    <x-page-header title="Staff & Stylist Management" subtitle="Employee profiles, stylist levels, schedules, service qualifications, commissions, and live attendance">
        <x-slot name="actions">
            <a href="{{ route('operations.job-positions') }}" class="btn-secondary text-xs">
                <x-icon name="briefcase" class="w-3.5 h-3.5" /> Job Positions
            </a>
            <button type="button" onclick="window.openModal('leave-request-modal')" class="btn-secondary text-xs">
                Request Leave / Shift Swap
            </button>
            @if($canManageStaff ?? true)
                <button type="button" onclick="window.openModal('add-staff-modal')" class="btn-primary text-xs">
                    <x-icon name="user-plus" class="w-3.5 h-3.5" /> Add Employee
                </button>
            @endif
        </x-slot>
    </x-page-header>

    @if(session('success'))
        <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-xs flex items-center justify-between animate-fade-in">
            <div class="flex items-center gap-2">
                <x-icon name="check" class="w-4 h-4 text-emerald-600 shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">✕</button>
        </div>
    @endif

    <!-- Staff Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5 mb-6" id="staff-cards-container">
        @forelse($staff as $s)
            <div class="salon-card p-5 flex flex-col justify-between transition-all hover:shadow-md border border-gray-200" id="staff-card-{{ $s['id'] }}">
                <div>
                    <!-- Card Top Header -->
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-full text-white font-bold text-sm flex items-center justify-center border-2 border-white shadow-xs shrink-0"
                                 id="staff-card-avatar-{{ $s['id'] }}"
                                 style="background-color: {{ $s['color_code'] ?? '#161E54' }};">
                                {{ $s['initials'] }}
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-gray-900" id="staff-card-name-{{ $s['id'] }}">{{ $s['name'] }}</h3>
                                <div class="flex items-center gap-1.5 mt-0.5">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200" id="staff-card-role-{{ $s['id'] }}">
                                        {{ $s['role'] }}
                                    </span>
                                    @if(isset($s['effective_premium']) && (float)$s['effective_premium'] > 0)
                                        <span class="text-[10px] text-amber-700 font-mono font-bold bg-amber-50 px-1 py-0.5 rounded border border-amber-200" id="staff-card-premium-{{ $s['id'] }}">
                                            +@currency($s['effective_premium'])
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div id="staff-card-status-badge-{{ $s['id'] }}">
                            <x-status-badge :status="$s['status']" />
                        </div>
                    </div>

                    <!-- Contact & Branch Details -->
                    <div class="space-y-1.5 text-xs text-gray-500 py-2.5 border-t border-b border-gray-100">
                        <div class="flex justify-between items-center">
                            <span>Primary Branch:</span>
                            <strong class="text-gray-800 font-medium" id="staff-card-branch-{{ $s['id'] }}">{{ $s['branch_name'] }}</strong>
                        </div>
                        <div class="flex justify-between items-center">
                            <span>Email:</span>
                            <span class="text-gray-700 truncate max-w-[180px]" id="staff-card-email-{{ $s['id'] }}">{{ $s['email'] ?: 'No email' }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span>Phone:</span>
                            <span class="text-gray-700 font-mono" id="staff-card-phone-{{ $s['id'] }}">{{ $s['phone'] ?: 'No phone' }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span>Rating:</span>
                            <span class="font-bold text-amber-600">★ {{ $s['rating'] }} ({{ $s['reviews_count'] }} reviews)</span>
                        </div>
                    </div>

                    <!-- Performance snapshot -->
                    <div class="grid grid-cols-3 gap-2 my-3 text-center">
                        <div class="bg-gray-50/80 p-2 rounded-lg border border-gray-100">
                            <span class="text-[10px] text-gray-400 block">Today's Sales</span>
                            <span class="text-xs font-bold text-gray-900 font-mono">@currency($s['today_revenue'], 0)</span>
                        </div>
                        <div class="bg-gray-50/80 p-2 rounded-lg border border-gray-100">
                            <span class="text-[10px] text-gray-400 block">Appointments</span>
                            <span class="text-xs font-bold text-gray-900 font-mono">{{ $s['today_appointments'] }}</span>
                        </div>
                        <div class="bg-gray-50/80 p-2 rounded-lg border border-gray-100">
                            <span class="text-[10px] text-gray-400 block">Commission</span>
                            <span class="text-xs font-bold text-emerald-700 font-mono" id="staff-card-comm-{{ $s['id'] }}">
                                {{ $s['commission_type'] === 'fixed' ? format_currency($s['commission_amount']) : $s['commission_rate'].'%' }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Footer Card Actions -->
                <div class="pt-3 border-t border-gray-100 space-y-2">
                    <div class="flex items-center justify-between text-[11px] text-gray-400">
                        <span>Utilization: <strong class="text-gray-800 font-mono">{{ $s['utilization'] }}%</strong></span>
                        <button type="button" onclick="viewStaffProfileSchedule({{ $s['id'] }})"
                                class="text-indigo-700 hover:text-indigo-900 font-medium hover:underline flex items-center gap-0.5">
                            Roster & Shifts →
                        </button>
                    </div>

                    <!-- Action Buttons -->
                    <div class="grid grid-cols-2 gap-2 pt-1">
                        <button type="button" onclick="openViewStaffModal({{ $s['id'] }})"
                                class="btn-secondary text-[11px] py-1.5 justify-center flex items-center gap-1.5">
                            <x-icon name="eye" class="w-3.5 h-3.5 text-gray-500" /> View Details
                        </button>

                        @if($canManageStaff ?? true)
                            <button type="button" onclick="openEditStaffModal({{ $s['id'] }})"
                                    class="btn-primary text-[11px] py-1.5 justify-center flex items-center gap-1.5 bg-[#161E54] hover:bg-[#1f2a75]">
                                <x-icon name="pencil" class="w-3.5 h-3.5 text-white" /> Edit Staff
                            </button>
                        @else
                            <a href="{{ route('operations.staff.edit', $s['id']) }}"
                               class="btn-secondary text-[11px] py-1.5 justify-center flex items-center gap-1.5">
                                Edit Staff
                            </a>
                        @endif
                    </div>

                    @if($isCompanyAdmin ?? true)
                        <div class="pt-1 flex items-center justify-between text-[11px]">
                            <a href="{{ route('operations.staff.edit', $s['id']) }}" class="text-gray-400 hover:text-gray-600 text-[10px]">
                                Full page edit ↗
                            </a>
                            <button type="button" onclick="toggleStaffStatusConfirm({{ $s['id'] }}, '{{ addslashes($s['name']) }}', {{ $s['is_active'] ? 'true' : 'false' }})"
                                    class="text-[11px] font-medium {{ $s['is_active'] ? 'text-rose-600 hover:text-rose-800' : 'text-emerald-600 hover:text-emerald-800' }} hover:underline">
                                {{ $s['is_active'] ? 'Deactivate Staff' : 'Reactivate Staff' }}
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full salon-card p-12 text-center border border-gray-200">
                <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-gray-100 flex items-center justify-center text-xl text-gray-400">👥</div>
                <p class="text-xs font-semibold text-gray-900 mb-1">No employees found. Add your first staff member.</p>
                <p class="text-[11px] text-gray-500 mb-4 max-w-sm mx-auto">Register hair stylists, colorists, therapists, and receptionists to assign appointment schedules and commissions.</p>
                <button type="button" onclick="window.openModal('add-staff-modal')" class="btn-primary text-xs">
                    <span>➕</span> Add Staff Member
                </button>
            </div>
        @endforelse
    </div>

    <!-- ============================================================== -->
    <!-- EDIT STAFF MODAL (MULTI-TAB COMPLETE FORM) -->
    <!-- ============================================================== -->
    <x-modal id="edit-staff-modal" title="Edit Staff Details" maxWidth="max-w-4xl" subtitle="Update employee details, stylist level, branch access, service pricing overrides, and weekly roster">
        <div class="bg-gray-50/80 -mx-6 -mt-4 px-6 pt-3 border-b border-gray-200 flex gap-2 overflow-x-auto text-xs font-semibold text-gray-600">
            <button type="button" onclick="switchModalTab('personal')" id="modal-tab-btn-personal"
                    class="modal-tab-btn pb-3 px-3 border-b-2 border-indigo-900 text-indigo-950 font-bold flex items-center gap-1.5 transition-all">
                <x-icon name="user" class="w-4 h-4" /> 1. Personal Info
            </button>
            <button type="button" onclick="switchModalTab('employment')" id="modal-tab-btn-employment"
                    class="modal-tab-btn pb-3 px-3 border-b-2 border-transparent text-gray-500 hover:text-gray-900 flex items-center gap-1.5 transition-all">
                <x-icon name="briefcase" class="w-4 h-4" /> 2. Employment & Branches
            </button>
            <button type="button" onclick="switchModalTab('services')" id="modal-tab-btn-services"
                    class="modal-tab-btn pb-3 px-3 border-b-2 border-transparent text-gray-500 hover:text-gray-900 flex items-center gap-1.5 transition-all">
                <x-icon name="sparkles" class="w-4 h-4" /> 3. Services & Pricing
            </button>
            <button type="button" onclick="switchModalTab('commission')" id="modal-tab-btn-commission"
                    class="modal-tab-btn pb-3 px-3 border-b-2 border-transparent text-gray-500 hover:text-gray-900 flex items-center gap-1.5 transition-all">
                <x-icon name="credit-card" class="w-4 h-4" /> 4. Commission & Premiums
            </button>
            <button type="button" onclick="switchModalTab('schedule')" id="modal-tab-btn-schedule"
                    class="modal-tab-btn pb-3 px-3 border-b-2 border-transparent text-gray-500 hover:text-gray-900 flex items-center gap-1.5 transition-all">
                <x-icon name="clock" class="w-4 h-4" /> 5. Schedule & Shifts
            </button>
        </div>

        <form id="edit-staff-modal-form" onsubmit="submitEditStaffForm(event)" class="mt-4 space-y-4">
            @csrf
            <input type="hidden" name="_method" value="PUT">
            <input type="hidden" id="edit-staff-id" name="id" value="">

            <!-- TAB 1: PERSONAL INFORMATION -->
            <div id="modal-tab-content-personal" class="modal-tab-content space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">First Name <span class="text-rose-500">*</span></label>
                        <input type="text" id="edit-first-name" name="first_name" required
                               class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-navy">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Last Name <span class="text-rose-500">*</span></label>
                        <input type="text" id="edit-last-name" name="last_name" required
                               class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-navy">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Employee Code</label>
                        <input type="text" id="edit-employee-code" name="employee_code" placeholder="EMP-001"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Email Address</label>
                        <input type="email" id="edit-email" name="email" placeholder="staff@salon.lk"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Telephone Number</label>
                        <input type="text" id="edit-phone" name="phone" placeholder="077 123 4567 / +94 77 123 4567"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">NIC Number</label>
                        <input type="text" id="edit-nic" name="nic" placeholder="199012345678 or 901234567V"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Address Line</label>
                    <input type="text" id="edit-address" name="address" placeholder="Street address / Premises"
                           class="w-full text-xs border border-gray-300 rounded-lg p-2">
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">City / Town</label>
                        <input type="text" id="edit-city" name="city" placeholder="e.g. Colombo 03"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">District</label>
                        <input type="text" id="edit-district" name="district" placeholder="e.g. Colombo"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Province</label>
                        <input type="text" id="edit-province" name="province" placeholder="e.g. Western"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Postal Code</label>
                        <input type="text" id="edit-postal-code" name="postal_code" placeholder="e.g. 00300"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Calendar Color Code</label>
                        <div class="flex items-center gap-2">
                            <input type="color" id="edit-color-code" name="color_code"
                                   class="h-8 w-12 rounded border border-gray-300 cursor-pointer p-0.5">
                            <span class="text-xs text-gray-500">Color used for staff booking slots</span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Employment Status</label>
                        <div class="flex items-center gap-4 mt-1.5">
                            <label class="inline-flex items-center gap-1.5 cursor-pointer text-xs">
                                <input type="radio" id="edit-status-active" name="is_active" value="1" class="text-indigo-900 focus:ring-navy">
                                <span class="text-emerald-700 font-semibold">Active (Available)</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 cursor-pointer text-xs">
                                <input type="radio" id="edit-status-inactive" name="is_active" value="0" class="text-rose-600 focus:ring-rose-500">
                                <span class="text-rose-700 font-semibold">Inactive (Off Duty)</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Bio / Professional Notes</label>
                    <textarea id="edit-bio" name="bio" rows="2" placeholder="Experience, certifications, hair styling specialty..."
                              class="w-full text-xs border border-gray-300 rounded-lg p-2"></textarea>
                </div>
            </div>

            <!-- TAB 2: EMPLOYMENT & BRANCHES -->
            <div id="modal-tab-content-employment" class="modal-tab-content hidden space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Job Title <span class="text-rose-500">*</span></label>
                        <input type="text" id="edit-job-title" name="job_title" required placeholder="e.g. Master Stylist"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Stylist Level</label>
                        <select id="edit-stylist-level-id" name="stylist_level_id" onchange="modalStylistLevelChanged(this)"
                                class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option value="">-- No Stylist Level (Standard) --</option>
                            @foreach($stylistLevels as $lvl)
                                <option value="{{ $lvl['id'] }}" data-name="{{ $lvl['name'] }}" data-premium="{{ $lvl['default_premium'] }}">
                                    {{ $lvl['name'] }} (+{{ format_currency($lvl['default_premium']) }})
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[10px] text-gray-400 mt-0.5" id="modal-level-note">
                            Sets configured level surcharge in POS transactions.
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Employment Type</label>
                        <select id="edit-employment-type" name="employment_type" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            @foreach(['Full-Time', 'Part-Time', 'Contract', 'Booth Renter', 'Commission-Only', 'Apprentice'] as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Joining Date</label>
                        <input type="date" id="edit-joining-date" name="joining_date"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Working Status</label>
                        <select id="edit-working-status" name="working_status" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            @foreach(['Active', 'On Duty', 'Off Duty', 'On Leave', 'Break', 'Deactivated'] as $st)
                                <option value="{{ $st }}">{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Assigned Branches Box -->
                <div class="p-3.5 bg-gray-50 rounded-xl border border-gray-200 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="text-xs font-bold text-gray-900">Branch Assignments</h4>
                            <p class="text-[11px] text-gray-500">Employee will only appear on POS & calendars of assigned branches</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5" id="modal-branches-container">
                        @foreach($branches as $b)
                            <div class="p-2.5 bg-white rounded-lg border border-gray-200 flex flex-col justify-between">
                                <label class="flex items-start gap-2 cursor-pointer">
                                    <input type="checkbox" name="branches[]" value="{{ $b['id'] }}" id="modal-branch-check-{{ $b['id'] }}"
                                           class="modal-branch-check mt-0.5 text-indigo-900 focus:ring-navy rounded">
                                    <div>
                                        <p class="text-xs font-semibold text-gray-900">{{ $b['name'] }}</p>
                                        <span class="text-[10px] text-gray-400 font-mono">{{ $b['code'] ?? 'BR-'.$b['id'] }}</span>
                                    </div>
                                </label>
                                <div class="mt-2 pt-1.5 border-t border-gray-100 flex items-center justify-between">
                                    <span class="text-[10px] text-gray-400">Primary:</span>
                                    <label class="inline-flex items-center gap-1 cursor-pointer">
                                        <input type="radio" name="primary_branch_id" value="{{ $b['id'] }}" id="modal-primary-branch-radio-{{ $b['id'] }}"
                                               class="modal-primary-branch-radio text-indigo-900 focus:ring-navy">
                                        <span class="text-[11px] text-gray-600 font-medium">Main</span>
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- TAB 3: SERVICES & PRICING -->
            <div id="modal-tab-content-services" class="modal-tab-content hidden space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-xs font-bold text-gray-900">Service Qualifications & Custom Pricing</h4>
                        <p class="text-[11px] text-gray-500">Configure which services this stylist can perform and staff-specific price overrides</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="modalSelectAllServices(true)" class="btn-secondary text-[10px] px-2 py-0.5">Select All</button>
                        <button type="button" onclick="modalSelectAllServices(false)" class="btn-secondary text-[10px] px-2 py-0.5">Deselect All</button>
                    </div>
                </div>

                <div class="relative">
                    <x-icon name="search" class="w-3.5 h-3.5 text-gray-400 absolute left-2.5 top-2" />
                    <input type="text" oninput="modalFilterServices(this.value)" placeholder="Search service name..."
                           class="w-full pl-8 pr-3 py-1.5 text-xs border border-gray-300 rounded-lg">
                </div>

                <div class="overflow-x-auto border border-gray-200 rounded-lg max-h-72 overflow-y-auto">
                    <table class="w-full text-left text-xs" id="modal-services-table">
                        <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 sticky top-0 z-10 font-semibold">
                            <tr>
                                <th class="p-2 w-10 text-center">Allow</th>
                                <th class="p-2">Service</th>
                                <th class="p-2">Base Price</th>
                                <th class="p-2">Staff Price Override (Rs.)</th>
                                <th class="p-2">Duration (mins)</th>
                                <th class="p-2">Service Premium (Rs.)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach($services as $svc)
                                <tr class="hover:bg-gray-50 modal-service-row" data-name="{{ strtolower($svc['name']) }}">
                                    <td class="p-2 text-center">
                                        <input type="checkbox" name="services[]" value="{{ $svc['id'] }}" id="modal-svc-check-{{ $svc['id'] }}"
                                               class="modal-service-check text-indigo-900 focus:ring-navy rounded">
                                    </td>
                                    <td class="p-2 font-medium text-gray-900">
                                        {{ $svc['name'] }}
                                        <span class="block text-[10px] text-gray-400">{{ $svc['category'] ?? '' }}</span>
                                    </td>
                                    <td class="p-2 font-mono text-gray-600">@currency($svc['price'])</td>
                                    <td class="p-2">
                                        <input type="number" step="0.01" min="0" name="service_prices[{{ $svc['id'] }}]" id="modal-svc-price-{{ $svc['id'] }}"
                                               placeholder="Base" class="w-24 text-xs border border-gray-300 rounded p-1 font-mono">
                                    </td>
                                    <td class="p-2">
                                        <input type="number" step="5" min="5" name="service_durations[{{ $svc['id'] }}]" id="modal-svc-dur-{{ $svc['id'] }}"
                                               placeholder="{{ $svc['duration'] ?? 30 }}" class="w-20 text-xs border border-gray-300 rounded p-1 font-mono">
                                    </td>
                                    <td class="p-2">
                                        <input type="number" step="0.01" min="0" name="service_premiums[{{ $svc['id'] }}]" id="modal-svc-prem-{{ $svc['id'] }}"
                                               placeholder="+Rs. 0.00" class="w-24 text-xs border border-gray-300 rounded p-1 font-mono">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 4: COMMISSION & PRICING -->
            <div id="modal-tab-content-commission" class="modal-tab-content hidden space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Commission Remuneration -->
                    <div class="p-4 bg-emerald-50/50 rounded-xl border border-emerald-200 space-y-3">
                        <div class="flex items-center gap-1.5 text-emerald-900 font-bold text-xs">
                            <x-icon name="credit-card" class="w-4 h-4 text-emerald-700" />
                            <span>Commission Remuneration</span>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Commission Type</label>
                            <div class="flex items-center gap-3">
                                <label class="inline-flex items-center gap-1.5 cursor-pointer text-xs">
                                    <input type="radio" id="modal-comm-type-percent" name="commission_type" value="percentage"
                                           class="text-emerald-700 focus:ring-emerald-600" onchange="modalToggleCommType()">
                                    <span>Percentage (%)</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer text-xs">
                                    <input type="radio" id="modal-comm-type-fixed" name="commission_type" value="fixed"
                                           class="text-emerald-700 focus:ring-emerald-600" onchange="modalToggleCommType()">
                                    <span>Fixed Amount (Rs.)</span>
                                </label>
                            </div>
                        </div>

                        <div id="modal-comm-percent-box">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Commission Rate (%)</label>
                            <div class="relative">
                                <input type="number" step="0.5" min="0" max="100" id="modal-comm-rate" name="commission_rate"
                                       class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono pr-7">
                                <span class="absolute right-2.5 top-2 text-xs font-bold text-gray-400">%</span>
                            </div>
                        </div>

                        <div id="modal-comm-fixed-box" class="hidden">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Fixed Amount (Rs.)</label>
                            <div class="relative">
                                <span class="absolute left-2.5 top-2 text-xs font-bold text-gray-400">Rs.</span>
                                <input type="number" step="0.50" min="0" id="modal-comm-amount" name="commission_amount"
                                       class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono pl-9">
                            </div>
                        </div>
                    </div>

                    <!-- Stylist Premiums -->
                    <div class="p-4 bg-indigo-50/50 rounded-xl border border-indigo-200 space-y-3">
                        <div class="flex items-center gap-1.5 text-indigo-950 font-bold text-xs">
                            <x-icon name="sparkles" class="w-4 h-4 text-indigo-700" />
                            <span>Stylist Level & Artist Premiums</span>
                        </div>

                        <div class="p-2.5 bg-white rounded-lg border border-indigo-100 text-xs space-y-1">
                            <div class="flex justify-between">
                                <span class="text-gray-500">Stylist Level:</span>
                                <strong id="modal-stylist-level-display" class="text-indigo-900 font-semibold">Standard</strong>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Default Level Premium:</span>
                                <strong id="modal-stylist-level-premium-display" class="font-mono text-emerald-700">+Rs. 0.00</strong>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">
                                Individual Stylist Premium Override (Rs.)
                            </label>
                            <div class="relative">
                                <span class="absolute left-2.5 top-2 text-xs font-bold text-gray-400">Rs.</span>
                                <input type="number" step="0.50" min="0" id="modal-individual-premium" name="individual_premium"
                                       placeholder="0.00" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono pl-9">
                            </div>
                            <span class="text-[10px] text-gray-400 block mt-1">
                                Overrides level default when greater than Rs. 0.00.
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 5: SCHEDULE & ROSTER -->
            <div id="modal-tab-content-schedule" class="modal-tab-content hidden space-y-2">
                <div class="flex items-center justify-between pb-2 border-b border-gray-100">
                    <div>
                        <h4 class="text-xs font-bold text-gray-900">Weekly Standard Working Shifts</h4>
                        <p class="text-[11px] text-gray-500">Set working days, daily shift times, and break periods</p>
                    </div>
                </div>

                @php
                    $modalDays = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 0 => 'Sunday'];
                @endphp

                <div class="space-y-1.5 max-h-64 overflow-y-auto pr-1">
                    @foreach($modalDays as $dNum => $dName)
                        <div class="p-2 bg-gray-50 rounded-lg border border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                            <label class="flex items-center gap-2 cursor-pointer font-semibold text-gray-900 w-28">
                                <input type="checkbox" name="schedules[{{ $dNum }}][is_working]" value="1" id="modal-sched-working-{{ $dNum }}"
                                       class="modal-sched-toggle text-indigo-900 focus:ring-navy rounded"
                                       onchange="modalToggleDaySchedule(this, {{ $dNum }})">
                                <span>{{ $dName }}</span>
                            </label>

                            <div id="modal-sched-times-{{ $dNum }}" class="flex-1 flex flex-wrap items-center gap-2">
                                <div class="flex items-center gap-1">
                                    <span class="text-gray-400 text-[10px]">Shift:</span>
                                    <input type="time" name="schedules[{{ $dNum }}][start_time]" id="modal-sched-start-{{ $dNum }}" value="09:00"
                                           class="text-xs border border-gray-300 rounded p-1 font-mono">
                                    <span class="text-gray-400">-</span>
                                    <input type="time" name="schedules[{{ $dNum }}][end_time]" id="modal-sched-end-{{ $dNum }}" value="17:30"
                                           class="text-xs border border-gray-300 rounded p-1 font-mono">
                                </div>

                                <div class="flex items-center gap-1 pl-2 border-l border-gray-300">
                                    <span class="text-gray-400 text-[10px]">Break:</span>
                                    <input type="time" name="schedules[{{ $dNum }}][break_start]" id="modal-sched-break-start-{{ $dNum }}" value="13:00"
                                           class="text-xs border border-gray-300 rounded p-1 font-mono">
                                    <span class="text-gray-400">-</span>
                                    <input type="time" name="schedules[{{ $dNum }}][break_end]" id="modal-sched-break-end-{{ $dNum }}" value="14:00"
                                           class="text-xs border border-gray-300 rounded p-1 font-mono">
                                </div>
                            </div>

                            <span class="text-[10px] font-mono text-gray-500 w-16 text-right" id="modal-sched-status-{{ $dNum }}">Scheduled</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Modal Errors Container -->
            <div id="modal-form-errors" class="hidden p-2.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg text-xs"></div>

            <div class="pt-3 border-t border-gray-200 flex items-center justify-between">
                <button type="button" onclick="window.closeModal('edit-staff-modal')" class="btn-secondary text-xs">Cancel</button>
                <div class="flex items-center gap-2">
                    <span id="modal-save-indicator" class="text-xs text-gray-500 hidden items-center gap-1">
                        <svg class="animate-spin h-3.5 w-3.5 text-indigo-700" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        Saving...
                    </span>
                    <button type="submit" id="modal-save-btn" class="btn-primary text-xs bg-[#161E54] hover:bg-[#1f2a75]">
                        <x-icon name="check" class="w-3.5 h-3.5" /> Save Changes
                    </button>
                </div>
            </div>
        </form>
    </x-modal>

    <!-- ============================================================== -->
    <!-- VIEW STAFF DETAILS MODAL -->
    <!-- ============================================================== -->
    <x-modal id="view-staff-details-modal" title="Staff Profile Details" maxWidth="max-w-2xl" subtitle="Employee qualifications, branch assignments, commission, and roster">
        <div class="space-y-4 text-xs">
            <!-- Header card -->
            <div class="p-4 bg-gray-50 rounded-xl border border-gray-200 flex items-start justify-between">
                <div class="flex items-center gap-3">
                    <div id="view-modal-avatar" class="w-12 h-12 rounded-full text-white font-bold text-sm flex items-center justify-center border-2 border-white shadow-xs bg-navy">
                        ST
                    </div>
                    <div>
                        <h4 id="view-modal-name" class="font-bold text-base text-gray-900">Staff Member</h4>
                        <div class="flex items-center gap-2 mt-0.5">
                            <span id="view-modal-role" class="px-2 py-0.5 rounded text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">Stylist</span>
                            <span id="view-modal-code" class="text-[10px] font-mono text-gray-500">EMP-001</span>
                            <span id="view-modal-status-badge"></span>
                        </div>
                    </div>
                </div>
                <div class="text-right">
                    <span class="text-[10px] text-gray-400 block">Base Commission</span>
                    <span id="view-modal-comm" class="font-mono font-bold text-emerald-700 text-sm">35%</span>
                </div>
            </div>

            <!-- Info Grid -->
            <div class="grid grid-cols-2 gap-3 p-3 bg-white rounded-lg border border-gray-200">
                <div>
                    <span class="text-gray-400 block text-[10px]">Email Address</span>
                    <strong id="view-modal-email" class="text-gray-800 font-medium">staff@salon.com</strong>
                </div>
                <div>
                    <span class="text-gray-400 block text-[10px]">Telephone</span>
                    <strong id="view-modal-phone" class="text-gray-800 font-medium">+1 555-0000</strong>
                </div>
                <div>
                    <span class="text-gray-400 block text-[10px]">Employment Type</span>
                    <strong id="view-modal-employment-type" class="text-gray-800 font-medium">Full-Time</strong>
                </div>
                <div>
                    <span class="text-gray-400 block text-[10px]">Joining Date</span>
                    <strong id="view-modal-joining-date" class="text-gray-800 font-medium">2024-01-15</strong>
                </div>
                <div class="col-span-2">
                    <span class="text-gray-400 block text-[10px]">Assigned Branches</span>
                    <div id="view-modal-branches" class="flex flex-wrap gap-1 mt-1"></div>
                </div>
            </div>

            <!-- Stylist & Pricing Summary -->
            <div class="p-3 bg-indigo-50/50 rounded-lg border border-indigo-100 flex items-center justify-between">
                <div>
                    <span class="text-[10px] text-gray-500 block">Configured Stylist Premium</span>
                    <span id="view-modal-premium" class="font-mono font-bold text-indigo-900 text-sm">+Rs. 0.00</span>
                </div>
                <div>
                    <span class="text-[10px] text-gray-500 block">Qualified Services</span>
                    <span id="view-modal-services-count" class="font-bold text-gray-800">0 services</span>
                </div>
            </div>

            <!-- Weekly Shifts Summary -->
            <div>
                <span class="font-bold text-gray-900 block mb-1.5">Weekly Working Schedule</span>
                <div id="view-modal-schedules-list" class="space-y-1 font-mono text-[11px]"></div>
            </div>
        </div>

        <x-slot name="footer">
            <button type="button" onclick="window.closeModal('view-staff-details-modal')" class="btn-secondary text-xs">Close</button>
            @if($canManageStaff ?? true)
                <button type="button" id="view-modal-edit-btn" onclick="" class="btn-primary text-xs">
                    <x-icon name="pencil" class="w-3.5 h-3.5" /> Edit Staff Details
                </button>
            @endif
        </x-slot>
    </x-modal>

    <!-- Staff Profile & Schedule Quick Modal -->
    <x-modal id="staff-profile-modal" title="Employee Weekly Roster" maxWidth="max-w-lg" subtitle="Working hours and attendance status">
        <div class="space-y-3 text-xs">
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-200 flex items-center justify-between">
                <div>
                    <h4 id="staff-modal-name" class="font-bold text-sm text-gray-900">Elena Rostova</h4>
                    <p id="staff-modal-role" class="text-indigo-700 font-medium">Master Stylist</p>
                </div>
                <div class="text-right">
                    <span class="text-[10px] text-gray-400 block">Commission</span>
                    <strong id="staff-modal-comm" class="text-emerald-700 font-mono">35%</strong>
                </div>
            </div>

            <div>
                <span class="font-bold text-gray-900 block mb-1">Standard Shifts</span>
                <div id="staff-modal-schedule-list" class="space-y-1 font-mono text-[11px]"></div>
            </div>
        </div>
        <x-slot name="footer">
            <button type="button" onclick="window.closeModal('staff-profile-modal')" class="btn-secondary text-xs">Close</button>
            @if($canManageStaff ?? true)
                <button type="button" id="staff-modal-edit-action-btn" class="btn-primary text-xs">
                    Edit Schedule & Staff
                </button>
            @endif
        </x-slot>
    </x-modal>

    <!-- Add Staff Modal -->
    <x-modal id="add-staff-modal" title="Add New Employee" maxWidth="max-w-lg" subtitle="Onboard a new stylist or team member to salon">
        <form action="{{ route('operations.staff.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">First Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="first_name" placeholder="First name" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Last Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="last_name" placeholder="Last name" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Employee Job Position</label>
                    <select name="job_position_id" id="add-modal-job-pos-select" onchange="onAddModalJobPositionChange(this)" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                        <option value="" data-name="" data-method="basic_plus_commission" data-basic="100000" data-comm="30" data-basis="personal_service" data-ot="1">-- Select Position / Custom --</option>
                        @foreach($jobPositions ?? [] as $jp)
                            <option value="{{ $jp['id'] }}"
                                    data-name="{{ $jp['name'] }}"
                                    data-method="{{ $jp['salary_method'] }}"
                                    data-basic="{{ $jp['default_basic_salary'] }}"
                                    data-comm-enabled="{{ $jp['commission_enabled'] ? '1' : '0' }}"
                                    data-comm="{{ $jp['default_commission_rate'] }}"
                                    data-basis="{{ $jp['commission_basis'] }}"
                                    data-ot="{{ $jp['overtime_eligible'] ? '1' : '0' }}">
                                {{ $jp['name'] }} ({{ $jp['department'] }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Job Title / Display Role <span class="text-rose-500">*</span></label>
                    <input type="text" id="add-modal-job-title" name="job_title" placeholder="e.g. Senior Hair Stylist" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Stylist Seniority Tier</label>
                    <select name="stylist_level_id" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                        <option value="">-- Standard Stylist --</option>
                        @foreach($stylistLevels as $lvl)
                            <option value="{{ $lvl['id'] }}">{{ $lvl['name'] }} (+{{ format_currency($lvl['default_premium']) }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Employment Type</label>
                    <select name="employment_type" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                        @foreach(['Full-Time', 'Part-Time', 'Contract', 'Booth Renter', 'Commission-Only', 'Apprentice'] as $type)
                            <option value="{{ $type }}">{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Salary & Commission Policy Section -->
            <div class="p-3 bg-indigo-50/60 rounded-lg border border-indigo-100 space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-indigo-950 flex items-center gap-1.5">
                        <x-icon name="credit-card" class="w-3.5 h-3.5 text-indigo-700" />
                        Salary & Commission Agreement
                    </span>
                    <span class="text-[10px] text-indigo-700 font-medium" id="add-modal-policy-badge">Auto-loaded from Position</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">Salary Payment Method</label>
                        <select name="salary_method" id="add-modal-salary-method" class="w-full text-xs border border-gray-300 rounded-lg p-1.5 bg-white" onchange="onAddModalSalaryMethodChange(this.value)">
                            <option value="fixed_salary">Method 1 — Fixed Salary</option>
                            <option value="commission_only">Method 2 — Commission Only</option>
                            <option value="basic_plus_commission" selected>Method 3 — Basic Salary + Commission</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">Monthly Basic Salary (LKR)</label>
                        <input type="number" step="1000" min="0" name="basic_salary" id="add-modal-basic-salary" value="100000" class="w-full text-xs border border-gray-300 rounded-lg p-1.5 font-mono font-bold">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">Commission %</label>
                        <input type="number" step="0.5" min="0" max="100" name="commission_rate" id="add-modal-comm-rate" value="30" class="w-full text-xs border border-gray-300 rounded-lg p-1.5 font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">Calculation Basis</label>
                        <select name="commission_basis" id="add-modal-comm-basis" class="w-full text-xs border border-gray-300 rounded-lg p-1.5 bg-white">
                            <option value="personal_service">A. Personal Service</option>
                            <option value="personal_product">B. Product Sales</option>
                            <option value="branch_sales">C. Branch Sales</option>
                            <option value="fixed_per_service">D. Fixed Per Service</option>
                            <option value="tiered">E. Tiered Volume</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">Monthly Allowance (LKR)</label>
                        <input type="number" step="500" min="0" name="monthly_allowance" id="add-modal-allowance" value="0" class="w-full text-xs border border-gray-300 rounded-lg p-1.5 font-mono">
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-4 text-[11px] text-gray-700 pt-1 border-t border-indigo-100">
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" name="overtime_eligible" id="add-modal-ot-eligible" value="1" checked class="rounded text-indigo-900 focus:ring-navy">
                        <span>Overtime Eligible</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" name="epf_eligible" id="add-modal-epf-eligible" value="1" checked class="rounded text-indigo-900 focus:ring-navy">
                        <span>Sri Lankan EPF (8% / 12%)</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" name="etf_eligible" id="add-modal-etf-eligible" value="1" checked class="rounded text-indigo-900 focus:ring-navy">
                        <span>ETF (3%)</span>
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Email Address</label>
                    <input type="email" name="email" placeholder="email@salon.lk" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Mobile (+94)</label>
                    <input type="text" name="phone" placeholder="077 123 4567" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">NIC Number</label>
                    <input type="text" name="nic" placeholder="199012345678 or 901234567V" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Address</label>
                <input type="text" name="address" placeholder="Residential address / Street" class="w-full text-xs border border-gray-300 rounded-lg p-2">
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">City / Town</label>
                    <input type="text" name="city" placeholder="e.g. Colombo 03" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">District</label>
                    <input type="text" name="district" placeholder="e.g. Colombo" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Province</label>
                    <input type="text" name="province" placeholder="e.g. Western" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Postal Code</label>
                    <input type="text" name="postal_code" placeholder="e.g. 00300" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Primary Branch</label>
                    <select name="branch_id" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                        @foreach($branches as $b)
                            <option value="{{ $b['id'] }}">{{ $b['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Commission %</label>
                    <input type="number" step="0.5" min="0" max="100" name="commission_rate" value="35" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono">
                </div>
            </div>

            <div class="pt-2 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="window.closeModal('add-staff-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs bg-[#161E54] hover:bg-[#1f2a75]">Save & Onboard</button>
            </div>
        </form>
    </x-modal>

    <!-- Leave Request Modal -->
    <x-modal id="leave-request-modal" title="Staff Leave & Time Off Request" maxWidth="max-w-md" subtitle="Submit planned vacation or medical leave">
        <form onsubmit="event.preventDefault(); window.closeModal('leave-request-modal'); window.showToast('Leave request submitted to owner!', 'success');" class="space-y-3 text-xs">
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Employee</label>
                <select class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white" required>
                    @foreach($staff as $s)
                        <option value="{{ $s['id'] }}">{{ $s['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Start Date</label>
                    <input type="date" value="{{ date('Y-m-d') }}" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">End Date</label>
                    <input type="date" value="{{ date('Y-m-d', strtotime('+3 days')) }}" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Reason for Leave</label>
                <textarea rows="2" placeholder="Vacation, medical, conference..." class="w-full text-xs border border-gray-300 rounded-lg p-2" required></textarea>
            </div>
            <div class="pt-2 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="window.closeModal('leave-request-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Submit Request</button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
    <script>
        // Global preloaded dataset
        const staffDataMap = @json(collect($staff)->keyBy('id'));
        const stylistLevelsData = @json($stylistLevels);
        const branchesData = @json($branches);
        const servicesData = @json($services);

        const dayNames = {
            1: 'Monday',
            2: 'Tuesday',
            3: 'Wednesday',
            4: 'Thursday',
            5: 'Friday',
            6: 'Saturday',
            0: 'Sunday'
        };

        // Tab Switching for Edit Modal
        function switchModalTab(tabName) {
            document.querySelectorAll('.modal-tab-content').forEach(c => c.classList.add('hidden'));
            document.querySelectorAll('.modal-tab-btn').forEach(b => {
                b.classList.remove('border-indigo-900', 'text-indigo-950', 'font-bold');
                b.classList.add('border-transparent', 'text-gray-500');
            });

            const content = document.getElementById(`modal-tab-content-${tabName}`);
            const btn = document.getElementById(`modal-tab-btn-${tabName}`);
            if (content) content.classList.remove('hidden');
            if (btn) {
                btn.classList.add('border-indigo-900', 'text-indigo-950', 'font-bold');
                btn.classList.remove('border-transparent', 'text-gray-500');
            }
        }

        function modalToggleCommType() {
            const isPercent = document.getElementById('modal-comm-type-percent')?.checked;
            document.getElementById('modal-comm-percent-box')?.classList.toggle('hidden', !isPercent);
            document.getElementById('modal-comm-fixed-box')?.classList.toggle('hidden', isPercent);
        }

        function modalStylistLevelChanged(selectEl) {
            const opt = selectEl.options[selectEl.selectedIndex];
            const name = opt ? opt.getAttribute('data-name') : 'Standard Stylist';
            const premium = opt ? parseFloat(opt.getAttribute('data-premium') || 0) : 0;

            const nameEl = document.getElementById('modal-stylist-level-display');
            const premEl = document.getElementById('modal-stylist-level-premium-display');
            const jobTitleInput = document.getElementById('edit-job-title');

            if (nameEl) nameEl.innerText = name || 'Standard Stylist';
            if (premEl) premEl.innerText = '+ Rs. ' + premium.toFixed(2);
            if (jobTitleInput && opt.value && (!jobTitleInput.value || jobTitleInput.value.includes('Stylist'))) {
                jobTitleInput.value = name;
            }
        }

        function modalFilterServices(term) {
            const lower = term.toLowerCase().trim();
            document.querySelectorAll('#modal-services-table .modal-service-row').forEach(row => {
                const name = row.getAttribute('data-name') || '';
                if (!lower || name.includes(lower)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        function modalSelectAllServices(checked) {
            document.querySelectorAll('#modal-services-table .modal-service-check').forEach(cb => {
                cb.checked = checked;
            });
        }

        function modalToggleDaySchedule(checkbox, day) {
            const timesBox = document.getElementById(`modal-sched-times-${day}`);
            const statusLabel = document.getElementById(`modal-sched-status-${day}`);
            if (timesBox) {
                timesBox.classList.toggle('opacity-40', !checkbox.checked);
                timesBox.classList.toggle('pointer-events-none', !checkbox.checked);
            }
            if (statusLabel) {
                statusLabel.innerText = checkbox.checked ? 'Scheduled' : 'Off Duty';
            }
        }

        // ==============================================================
        // OPEN EDIT STAFF MODAL WITH EXISTING EMPLOYEE INFORMATION
        // ==============================================================
        function openEditStaffModal(staffId) {
            const st = staffDataMap[staffId];
            if (!st) {
                console.error("Staff member not found for ID:", staffId);
                return;
            }

            // Reset tab to 1
            switchModalTab('personal');

            // Populate Form fields automatically from existing MySQL data
            document.getElementById('edit-staff-id').value = st.id;
            document.getElementById('edit-first-name').value = st.first_name || '';
            document.getElementById('edit-last-name').value = st.last_name || '';
            document.getElementById('edit-employee-code').value = st.employee_code || '';
            document.getElementById('edit-email').value = st.email || '';
            document.getElementById('edit-phone').value = st.phone || '';
            if (document.getElementById('edit-nic')) document.getElementById('edit-nic').value = st.nic || '';
            document.getElementById('edit-address').value = st.address || '';
            if (document.getElementById('edit-city')) document.getElementById('edit-city').value = st.city || '';
            if (document.getElementById('edit-district')) document.getElementById('edit-district').value = st.district || '';
            if (document.getElementById('edit-province')) document.getElementById('edit-province').value = st.province || '';
            if (document.getElementById('edit-postal-code')) document.getElementById('edit-postal-code').value = st.postal_code || '';
            document.getElementById('edit-color-code').value = st.color_code || '#4F46E5';
            document.getElementById('edit-bio').value = st.bio || '';

            // Status radio
            if (st.is_active) {
                document.getElementById('edit-status-active').checked = true;
            } else {
                document.getElementById('edit-status-inactive').checked = true;
            }

            // Employment Details
            document.getElementById('edit-job-title').value = st.job_title || 'Stylist';
            const levelSelect = document.getElementById('edit-stylist-level-id');
            if (levelSelect) {
                levelSelect.value = st.stylist_level_id || '';
                modalStylistLevelChanged(levelSelect);
            }
            document.getElementById('edit-employment-type').value = st.employment_type || 'Full-Time';
            document.getElementById('edit-joining-date').value = st.joining_date || '';
            document.getElementById('edit-working-status').value = st.working_status || 'Active';

            // Branches
            const assignedBranches = st.branch_ids || [];
            const primaryBranchId = st.primary_branch_id || (assignedBranches[0] || null);
            document.querySelectorAll('.modal-branch-check').forEach(cb => {
                const bId = parseInt(cb.value);
                cb.checked = assignedBranches.includes(bId);
            });
            document.querySelectorAll('.modal-primary-branch-radio').forEach(r => {
                r.checked = (parseInt(r.value) === parseInt(primaryBranchId));
            });

            // Service assignments & custom pricing
            const assignedServices = st.assigned_service_ids || [];
            const svcPrices = st.service_prices || {};
            const svcDurations = st.service_durations || {};
            const svcPremiums = st.service_premiums || {};

            document.querySelectorAll('.modal-service-check').forEach(cb => {
                const sId = parseInt(cb.value);
                const isAssigned = assignedServices.includes(sId);
                cb.checked = isAssigned;

                const priceInput = document.getElementById(`modal-svc-price-${sId}`);
                const durInput = document.getElementById(`modal-svc-dur-${sId}`);
                const premInput = document.getElementById(`modal-svc-prem-${sId}`);

                if (priceInput) priceInput.value = (svcPrices[sId] !== undefined && svcPrices[sId] !== null) ? svcPrices[sId] : '';
                if (durInput) durInput.value = (svcDurations[sId] !== undefined && svcDurations[sId] !== null) ? svcDurations[sId] : '';
                if (premInput) premInput.value = (svcPremiums[sId] !== undefined && svcPremiums[sId] !== null) ? svcPremiums[sId] : '';
            });

            // Commission & Premiums
            const isPercent = (st.commission_type !== 'fixed');
            if (isPercent) {
                document.getElementById('modal-comm-type-percent').checked = true;
            } else {
                document.getElementById('modal-comm-type-fixed').checked = true;
            }
            modalToggleCommType();
            document.getElementById('modal-comm-rate').value = st.commission_rate || 35;
            document.getElementById('modal-comm-amount').value = st.commission_amount || 0;
            document.getElementById('modal-individual-premium').value = (st.individual_premium !== undefined) ? st.individual_premium : 0;

            // Schedules (0..6)
            const schedules = st.schedules || {};
            for (let d = 0; d <= 6; d++) {
                const daySched = schedules[d];
                const cb = document.getElementById(`modal-sched-working-${d}`);
                const startInput = document.getElementById(`modal-sched-start-${d}`);
                const endInput = document.getElementById(`modal-sched-end-${d}`);
                const breakStartInput = document.getElementById(`modal-sched-break-start-${d}`);
                const breakEndInput = document.getElementById(`modal-sched-break-end-${d}`);

                const isWorking = daySched ? Boolean(daySched.is_working) : (d >= 1 && d <= 5);
                if (cb) {
                    cb.checked = isWorking;
                    modalToggleDaySchedule(cb, d);
                }
                if (startInput && daySched?.start_time) startInput.value = daySched.start_time.substring(0, 5);
                if (endInput && daySched?.end_time) endInput.value = daySched.end_time.substring(0, 5);
                if (breakStartInput && daySched?.break_start) breakStartInput.value = daySched.break_start.substring(0, 5);
                if (breakEndInput && daySched?.break_end) breakEndInput.value = daySched.break_end.substring(0, 5);
            }

            // Clear errors and show modal
            document.getElementById('modal-form-errors').classList.add('hidden');
            window.openModal('edit-staff-modal');
        }

        // ==============================================================
        // SUBMIT EDIT STAFF FORM (AJAX VIA PUT)
        // ==============================================================
        async function submitEditStaffForm(event) {
            event.preventDefault();
            const form = event.target;
            const staffId = document.getElementById('edit-staff-id').value;
            const saveBtn = document.getElementById('modal-save-btn');
            const saveIndicator = document.getElementById('modal-save-indicator');
            const errorsBox = document.getElementById('modal-form-errors');

            errorsBox.classList.add('hidden');
            errorsBox.innerHTML = '';
            saveBtn.disabled = true;
            saveIndicator.classList.remove('hidden');
            saveIndicator.classList.add('flex');

            try {
                const formData = new FormData(form);
                const url = `/operations/staff/${staffId}`;
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

                const response = await fetch(url, {
                    method: 'POST', // with _method: PUT inside FormData
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                const result = await response.json();

                if (!response.ok) {
                    if (result.errors) {
                        const errorList = Object.values(result.errors).flat();
                        errorsBox.innerHTML = `<strong>Please fix the errors below:</strong><ul class="list-disc pl-4 mt-1">${errorList.map(e => `<li>${e}</li>`).join('')}</ul>`;
                        errorsBox.classList.remove('hidden');
                    } else {
                        errorsBox.innerHTML = result.message || 'An error occurred while saving staff details.';
                        errorsBox.classList.remove('hidden');
                    }
                    saveBtn.disabled = false;
                    saveIndicator.classList.add('hidden');
                    saveIndicator.classList.remove('flex');
                    return;
                }

                // SUCCESS: Update in-memory state and DOM card immediately!
                const updatedStaff = result.staff;
                staffDataMap[staffId] = updatedStaff;

                updateStaffCardDOM(updatedStaff);

                window.closeModal('edit-staff-modal');
                window.showToast(result.message || 'Staff member updated successfully!', 'success');
            } catch (error) {
                console.error("Staff update error:", error);
                errorsBox.innerHTML = 'Network or server error while updating staff details.';
                errorsBox.classList.remove('hidden');
            } finally {
                saveBtn.disabled = false;
                saveIndicator.classList.add('hidden');
                saveIndicator.classList.remove('flex');
            }
        }

        // ==============================================================
        // IN-PLACE DOM REFRESH FOR STAFF CARD
        // ==============================================================
        function updateStaffCardDOM(st) {
            const cardName = document.getElementById(`staff-card-name-${st.id}`);
            const cardRole = document.getElementById(`staff-card-role-${st.id}`);
            const cardPremium = document.getElementById(`staff-card-premium-${st.id}`);
            const cardBranch = document.getElementById(`staff-card-branch-${st.id}`);
            const cardEmail = document.getElementById(`staff-card-email-${st.id}`);
            const cardPhone = document.getElementById(`staff-card-phone-${st.id}`);
            const cardComm = document.getElementById(`staff-card-comm-${st.id}`);
            const cardAvatar = document.getElementById(`staff-card-avatar-${st.id}`);
            const cardStatusBadge = document.getElementById(`staff-card-status-badge-${st.id}`);

            if (cardName) cardName.innerText = st.name;
            if (cardRole) cardRole.innerText = st.role;
            if (cardBranch) cardBranch.innerText = st.branch_name;
            if (cardEmail) cardEmail.innerText = st.email || 'No email';
            if (cardPhone) cardPhone.innerText = st.phone || 'No phone';

            if (cardComm) {
                cardComm.innerText = st.commission_type === 'fixed'
                    ? 'Rs. ' + (parseFloat(st.commission_amount) || 0).toFixed(2)
                    : (parseFloat(st.commission_rate) || 0) + '%';
            }

            if (cardAvatar) {
                cardAvatar.innerText = st.initials;
                cardAvatar.style.backgroundColor = st.color_code || '#161E54';
            }

            if (cardPremium) {
                if (parseFloat(st.effective_premium) > 0) {
                    cardPremium.innerText = '+ Rs. ' + parseFloat(st.effective_premium).toFixed(2);
                    cardPremium.classList.remove('hidden');
                } else {
                    cardPremium.classList.add('hidden');
                }
            }

            if (cardStatusBadge) {
                cardStatusBadge.innerHTML = `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold ${st.is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-gray-100 text-gray-700 border border-gray-200'}">${st.status}</span>`;
            }
        }

        // ==============================================================
        // TOGGLE STAFF STATUS (DEACTIVATE / REACTIVATE)
        // ==============================================================
        async function toggleStaffStatusConfirm(staffId, staffName, isActive) {
            const actionText = isActive ? 'deactivate' : 'reactivate';
            if (!confirm(`Are you sure you want to ${actionText} ${staffName}?`)) {
                return;
            }

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const response = await fetch(`/operations/staff/${staffId}/toggle-status`, {
                    method: 'PATCH',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const result = await response.json();
                if (response.ok && result.success) {
                    if (staffDataMap[staffId]) {
                        staffDataMap[staffId].is_active = result.is_active;
                        staffDataMap[staffId].status = result.status;
                        updateStaffCardDOM(staffDataMap[staffId]);
                    }
                    window.showToast(result.message, 'success');
                } else {
                    window.showToast(result.message || 'Failed to change staff status.', 'error');
                }
            } catch (err) {
                console.error(err);
                window.showToast('Network error while updating staff status.', 'error');
            }
        }

        // ==============================================================
        // VIEW DETAILS MODAL
        // ==============================================================
        function openViewStaffModal(staffId) {
            const st = staffDataMap[staffId];
            if (!st) return;

            document.getElementById('view-modal-name').innerText = st.name;
            document.getElementById('view-modal-role').innerText = st.role;
            document.getElementById('view-modal-code').innerText = st.employee_code || 'EMP-' + st.id;
            document.getElementById('view-modal-email').innerText = st.email || 'None';
            document.getElementById('view-modal-phone').innerText = st.phone || 'None';
            document.getElementById('view-modal-employment-type').innerText = st.employment_type || 'Full-Time';
            document.getElementById('view-modal-joining-date').innerText = st.joining_date || 'N/A';
            document.getElementById('view-modal-comm').innerText = st.commission_type === 'fixed'
                ? 'Rs. ' + (parseFloat(st.commission_amount) || 0).toFixed(2)
                : (st.commission_rate || 35) + '%';
            document.getElementById('view-modal-premium').innerText = '+ Rs. ' + (parseFloat(st.effective_premium) || 0).toFixed(2);
            document.getElementById('view-modal-services-count').innerText = (st.assigned_service_ids?.length || 0) + ' services qualified';

            const avatar = document.getElementById('view-modal-avatar');
            if (avatar) {
                avatar.innerText = st.initials;
                avatar.style.backgroundColor = st.color_code || '#161E54';
            }

            const branchesBox = document.getElementById('view-modal-branches');
            if (branchesBox) {
                branchesBox.innerHTML = (st.branches || ['Main Branch']).map(b => `
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-gray-100 text-gray-700 border border-gray-200">${b}</span>
                `).join('');
            }

            const schedBox = document.getElementById('view-modal-schedules-list');
            if (schedBox) {
                const schedules = st.schedules || {};
                let html = '';
                for (let d = 1; d <= 7; d++) {
                    const dayKey = d === 7 ? 0 : d;
                    const sched = schedules[dayKey];
                    const isWorking = sched ? Boolean(sched.is_working) : (dayKey >= 1 && dayKey <= 5);
                    const dayName = dayNames[dayKey];
                    const times = isWorking && sched?.start_time ? `${sched.start_time.substring(0,5)} - ${sched.end_time.substring(0,5)}` : (isWorking ? '09:00 - 17:30' : 'Rostered Off');

                    html += `
                        <div class="flex justify-between p-1.5 ${isWorking ? 'bg-gray-50' : 'bg-rose-50/50 text-rose-700'} rounded">
                            <span>${dayName}:</span>
                            <span class="font-bold">${times}</span>
                        </div>
                    `;
                }
                schedBox.innerHTML = html;
            }

            const editBtn = document.getElementById('view-modal-edit-btn');
            if (editBtn) {
                editBtn.onclick = () => {
                    window.closeModal('view-staff-details-modal');
                    openEditStaffModal(staffId);
                };
            }

            window.openModal('view-staff-details-modal');
        }

        // ==============================================================
        // SCHEDULE QUICK VIEW
        // ==============================================================
        function viewStaffProfileSchedule(staffId) {
            const st = staffDataMap[staffId];
            if (!st) return;

            document.getElementById('staff-modal-name').innerText = st.name;
            document.getElementById('staff-modal-role').innerText = st.role;
            document.getElementById('staff-modal-comm').innerText = st.commission_type === 'fixed'
                ? 'Rs. ' + (parseFloat(st.commission_amount) || 0).toFixed(2)
                : (st.commission_rate || 35) + '%';

            const listEl = document.getElementById('staff-modal-schedule-list');
            if (listEl) {
                const schedules = st.schedules || {};
                let html = '';
                for (let d = 1; d <= 7; d++) {
                    const dayKey = d === 7 ? 0 : d;
                    const sched = schedules[dayKey];
                    const isWorking = sched ? Boolean(sched.is_working) : (dayKey >= 1 && dayKey <= 5);
                    const dayName = dayNames[dayKey];
                    const times = isWorking && sched?.start_time ? `${sched.start_time.substring(0,5)} - ${sched.end_time.substring(0,5)}` : (isWorking ? '09:00 - 17:30' : 'Rostered Off');

                    html += `
                        <div class="flex justify-between p-1.5 ${isWorking ? 'bg-gray-50' : 'bg-rose-50/60 text-rose-700'} rounded">
                            <span>${dayName}:</span>
                            <span class="font-bold">${times}</span>
                        </div>
                    `;
                }
                listEl.innerHTML = html;
            }

            const actionBtn = document.getElementById('staff-modal-edit-action-btn');
            if (actionBtn) {
                actionBtn.onclick = () => {
                    window.closeModal('staff-profile-modal');
                    openEditStaffModal(staffId);
                };
            }

            window.openModal('staff-profile-modal');
        }

        function openNewStaffModal() {
            window.openModal('add-staff-modal');
        }

        function onAddModalJobPositionChange(select) {
            const opt = select.options[select.selectedIndex];
            if (!opt) return;

            const name = opt.dataset.name || '';
            const method = opt.dataset.method || 'basic_plus_commission';
            const basic = opt.dataset.basic || '100000';
            const comm = opt.dataset.comm || '30';
            const basis = opt.dataset.basis || 'personal_service';
            const ot = opt.dataset.ot === '1';

            if (name) {
                const titleInput = document.getElementById('add-modal-job-title');
                if (titleInput) titleInput.value = name;
            }

            const methodSelect = document.getElementById('add-modal-salary-method');
            if (methodSelect) methodSelect.value = method;

            const basicInput = document.getElementById('add-modal-basic-salary');
            if (basicInput) basicInput.value = basic;

            const commInput = document.getElementById('add-modal-comm-rate');
            if (commInput) commInput.value = comm;

            const basisSelect = document.getElementById('add-modal-comm-basis');
            if (basisSelect) basisSelect.value = basis;

            const otCheckbox = document.getElementById('add-modal-ot-eligible');
            if (otCheckbox) otCheckbox.checked = ot;

            const badge = document.getElementById('add-modal-policy-badge');
            if (badge) {
                badge.innerText = name ? `Loaded from: ${name}` : 'Custom / Unassigned';
            }

            onAddModalSalaryMethodChange(method);
        }

        function onAddModalSalaryMethodChange(method) {
            const basicInput = document.getElementById('add-modal-basic-salary');
            const commInput = document.getElementById('add-modal-comm-rate');
            if (method === 'commission_only') {
                if (basicInput) basicInput.value = '0';
            } else if (method === 'fixed_salary') {
                if (commInput) commInput.value = '0';
            }
        }
    </script>
    @endpush
</x-layouts.app>
