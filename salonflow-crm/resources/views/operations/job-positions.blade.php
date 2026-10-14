<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Employee Job Positions & Salary Defaults</x-slot>

    <x-page-header title="Employee Job Positions & Compensation Defaults" subtitle="Company-specific job roles, department tiers, default basic salaries, commission schemes, and overtime rules for {{ $currentTenant['name'] }}">
        <x-slot name="actions">
            <a href="{{ route('operations.staff') }}" class="btn-secondary text-xs">
                ← Back to Staff Roster
            </a>
            @if($canManagePositions ?? true)
                <button type="button" onclick="window.openModal('template-picker-modal')" class="btn-secondary text-xs border-indigo-300 text-indigo-900 bg-indigo-50/70 hover:bg-indigo-100">
                    <x-icon name="sparkles" class="w-3.5 h-3.5 text-indigo-700" /> Standard Templates Library
                </button>
                <button type="button" onclick="openCreatePositionModal()" class="btn-primary text-xs">
                    <x-icon name="plus" class="w-3.5 h-3.5" /> Add Job Position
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
    @if(session('error'))
        <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg text-xs flex items-center justify-between">
            <span>{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800">✕</button>
        </div>
    @endif

    <!-- Quick Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="salon-card p-4 border border-gray-200">
            <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider block">Configured Positions</span>
            <div class="flex items-baseline justify-between mt-1">
                <span class="text-2xl font-bold text-gray-900 font-mono">{{ count($positions) }}</span>
                <span class="text-xs text-indigo-600 font-medium">Tenant Scoped</span>
            </div>
        </div>
        <div class="salon-card p-4 border border-gray-200">
            <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider block">Assigned Staff</span>
            <div class="flex items-baseline justify-between mt-1">
                <span class="text-2xl font-bold text-emerald-700 font-mono">{{ $assignedStaff->whereNotNull('job_position_id')->count() }} / {{ $assignedStaff->count() }}</span>
                <span class="text-xs text-gray-500">Employees</span>
            </div>
        </div>
        <div class="salon-card p-4 border border-gray-200">
            <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider block">Salary Methods Active</span>
            <div class="flex items-baseline justify-between mt-1">
                <span class="text-sm font-bold text-navy truncate">Fixed • Comm • Hybrid</span>
                <span class="text-xs text-amber-600 font-mono">3 Types</span>
            </div>
        </div>
        <div class="salon-card p-4 border border-gray-200">
            <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider block">Overtime Eligible</span>
            <div class="flex items-baseline justify-between mt-1">
                <span class="text-2xl font-bold text-indigo-900 font-mono">{{ collect($positions)->where('overtime_eligible', true)->count() }}</span>
                <span class="text-xs text-gray-500">Positions</span>
            </div>
        </div>
    </div>

    <!-- Search & Filter Controls -->
    <div class="salon-card p-4 mb-6 border border-gray-200 flex flex-col md:flex-row items-center justify-between gap-4">
        <div class="relative w-full md:w-80">
            <input type="text" id="position-search-input" onkeyup="filterPositions()"
                   placeholder="Search job position or title..."
                   class="w-full text-xs pl-8 pr-3 py-2 border border-gray-300 rounded-lg">
            <span class="absolute left-2.5 top-2.5 text-gray-400">🔍</span>
        </div>
        <div class="flex items-center gap-2 overflow-x-auto w-full md:w-auto text-xs pb-1 md:pb-0">
            <span class="text-gray-500 font-semibold whitespace-nowrap">Department:</span>
            <button type="button" onclick="filterDepartment('all', this)" class="dept-filter-btn px-2.5 py-1 rounded-md font-semibold bg-[#161E54] text-white">All</button>
            <button type="button" onclick="filterDepartment('Management', this)" class="dept-filter-btn px-2.5 py-1 rounded-md font-medium text-gray-600 hover:bg-gray-100">Management</button>
            <button type="button" onclick="filterDepartment('Front Office', this)" class="dept-filter-btn px-2.5 py-1 rounded-md font-medium text-gray-600 hover:bg-gray-100">Front Office</button>
            <button type="button" onclick="filterDepartment('Hair Services', this)" class="dept-filter-btn px-2.5 py-1 rounded-md font-medium text-gray-600 hover:bg-gray-100">Hair Services</button>
            <button type="button" onclick="filterDepartment('Beauty & Spa', this)" class="dept-filter-btn px-2.5 py-1 rounded-md font-medium text-gray-600 hover:bg-gray-100">Beauty & Spa</button>
            <button type="button" onclick="filterDepartment('Administration', this)" class="dept-filter-btn px-2.5 py-1 rounded-md font-medium text-gray-600 hover:bg-gray-100">Administration</button>
            <button type="button" onclick="filterDepartment('Support', this)" class="dept-filter-btn px-2.5 py-1 rounded-md font-medium text-gray-600 hover:bg-gray-100">Support</button>
        </div>
    </div>

    <!-- Job Positions Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 mb-8" id="positions-grid">
        @forelse($positions as $pos)
            <div class="position-card salon-card p-5 border border-gray-200 flex flex-col justify-between hover:shadow-md transition-all"
                 data-name="{{ strtolower($pos['name']) }}"
                 data-dept="{{ $pos['department'] }}">
                <div>
                    <!-- Header -->
                    <div class="flex items-start justify-between gap-3 mb-2">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-100">
                                {{ $pos['department'] }}
                            </span>
                            <h3 class="text-base font-bold text-gray-900 mt-1.5">{{ $pos['name'] }}</h3>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $pos['is_active'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-gray-100 text-gray-600 border border-gray-200' }}">
                            {{ ucfirst($pos['status']) }}
                        </span>
                    </div>

                    <p class="text-xs text-gray-500 line-clamp-2 mb-4">{{ $pos['description'] ?: 'Configured job position for salon staff compensation.' }}</p>

                    <!-- Compensation Policy Snapshot -->
                    <div class="p-3 bg-gray-50/80 rounded-lg border border-gray-100 text-xs space-y-1.5 mb-4">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-500">Salary Method:</span>
                            <strong class="text-gray-900 font-semibold">{{ $pos['salary_method_label'] }}</strong>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-500">Default Basic:</span>
                            <strong class="font-mono text-navy font-bold">@currency($pos['default_basic_salary'])</strong>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-500">Commission:</span>
                            @if($pos['commission_enabled'])
                                <span class="font-mono font-bold text-emerald-700">{{ $pos['default_commission_rate'] }}% ({{ $pos['commission_basis_label'] }})</span>
                            @else
                                <span class="text-gray-400 font-medium">Disabled</span>
                            @endif
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-500">Overtime:</span>
                            @if($pos['overtime_eligible'])
                                <span class="text-indigo-700 font-semibold">Eligible ({{ $pos['overtime_rate_multiplier'] }}x)</span>
                            @else
                                <span class="text-gray-400">Exempt</span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Footer Card Actions -->
                <div class="pt-3 border-t border-gray-100 flex items-center justify-between text-xs">
                    <span class="text-gray-500 font-medium">
                        <strong>{{ $pos['staff_count'] }}</strong> {{ Str::plural('staff', $pos['staff_count']) }} assigned
                    </span>
                    @if($canManagePositions ?? true)
                        <div class="flex items-center gap-1.5">
                            <button type="button" onclick='openEditPositionModal(@json($pos))'
                                    class="p-1.5 text-gray-600 hover:text-indigo-700 hover:bg-indigo-50 rounded" title="Edit Position">
                                ✎ Edit
                            </button>
                            @if($pos['staff_count'] === 0)
                                <form action="{{ route('operations.job-positions.destroy', $pos['id']) }}" method="POST"
                                      onsubmit="return confirm('Delete unused position {{ $pos['name'] }}?');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded" title="Delete Position">
                                        ✕
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full salon-card p-12 text-center border border-dashed border-gray-300">
                <span class="text-3xl block mb-2">💼</span>
                <h4 class="text-sm font-bold text-gray-900">No Job Positions Configured Yet</h4>
                <p class="text-xs text-gray-500 max-w-md mx-auto mt-1 mb-4">
                    Your salon currently has no job positions defined. You can start by adopting standard templates from the curated library or creating your own custom positions.
                </p>
                <div class="flex items-center justify-center gap-3">
                    <button type="button" onclick="window.openModal('template-picker-modal')" class="btn-primary text-xs bg-[#161E54]">
                        Explore Standard Templates
                    </button>
                    <button type="button" onclick="openCreatePositionModal()" class="btn-secondary text-xs">
                        Create Custom Position
                    </button>
                </div>
            </div>
        @endforelse
    </div>

    <!-- Standard Templates Picker Modal -->
    <x-modal id="template-picker-modal" title="Standard Job Position Templates Library" maxWidth="max-w-3xl" subtitle="Quickly adopt standard salon & spa roles with Sri Lankan compensation defaults">
        <div class="space-y-4 max-h-[70vh] overflow-y-auto p-1 text-xs">
            <p class="text-gray-600 leading-relaxed">
                Select any curated position template below to activate it for <strong>{{ $currentTenant['name'] }}</strong>. All basic salary and commission figures are company-specific defaults that you can adjust at any time.
            </p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($templates as $tpl)
                    @php
                        $alreadyExists = collect($positions)->contains('name', $tpl['name']);
                    @endphp
                    <div class="p-3.5 rounded-lg border {{ $alreadyExists ? 'bg-gray-50/80 border-gray-200 opacity-60' : 'bg-white border-gray-200 hover:border-indigo-300' }} flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-[10px] uppercase font-bold text-indigo-700 px-1.5 py-0.5 rounded bg-indigo-50 border border-indigo-100">
                                    {{ $tpl['department'] }}
                                </span>
                                @if($alreadyExists)
                                    <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">Already Added ✓</span>
                                @endif
                            </div>
                            <h4 class="text-xs font-bold text-gray-900 mt-1">{{ $tpl['name'] }}</h4>
                            <p class="text-[11px] text-gray-500 mt-0.5 line-clamp-2">{{ $tpl['description'] }}</p>

                            <div class="mt-2 text-[11px] space-y-0.5 text-gray-600 font-mono">
                                <div>Default Basic: <strong>@currency($tpl['default_basic_salary'])</strong></div>
                                <div>Commission: <strong>{{ $tpl['commission_enabled'] ? $tpl['default_commission_rate'] . '% (' . ucfirst(str_replace('_', ' ', $tpl['commission_basis'])) . ')' : 'None' }}</strong></div>
                            </div>
                        </div>

                        <div class="mt-3 pt-2 border-t border-gray-100 flex justify-end">
                            @if(!$alreadyExists)
                                <form action="{{ route('operations.job-positions.template') }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="template_name" value="{{ $tpl['name'] }}">
                                    <button type="submit" class="btn-primary text-[11px] py-1 px-3 bg-[#161E54]">
                                        + Adopt Position
                                    </button>
                                </form>
                            @else
                                <span class="text-[11px] text-gray-400">Position Active</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="pt-3 border-t border-gray-200 flex justify-end">
            <button type="button" onclick="window.closeModal('template-picker-modal')" class="btn-secondary text-xs">Close</button>
        </div>
    </x-modal>

    <!-- Create / Edit Job Position Modal -->
    <x-modal id="job-position-form-modal" title="Job Position Configuration" maxWidth="max-w-lg" subtitle="Configure employee job title, salary payment method, and default compensation">
        <form id="job-position-form" action="{{ route('operations.job-positions.store') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            <div id="position-method-spoof"></div>

            <div class="grid grid-cols-2 gap-3">
                <div class="col-span-2 sm:col-span-1">
                    <label class="block font-semibold text-gray-700 mb-1">Position Name <span class="text-rose-500">*</span></label>
                    <input type="text" id="pos-name" name="name" placeholder="e.g. Senior Hair Stylist" class="w-full text-xs border border-gray-300 rounded-lg p-2.5" required>
                </div>
                <div class="col-span-2 sm:col-span-1">
                    <label class="block font-semibold text-gray-700 mb-1">Department / Category <span class="text-rose-500">*</span></label>
                    <select id="pos-department" name="department" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white" required>
                        <option value="Hair Services">Hair Services</option>
                        <option value="Beauty & Spa">Beauty & Spa</option>
                        <option value="Front Office">Front Office</option>
                        <option value="Management">Management</option>
                        <option value="Administration">Administration</option>
                        <option value="Support">Support</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Description / Responsibilities</label>
                <textarea id="pos-description" name="description" rows="2" placeholder="Brief outline of duties, requirements, and scope..." class="w-full text-xs border border-gray-300 rounded-lg p-2.5"></textarea>
            </div>

            <div class="p-3 bg-indigo-50/50 rounded-lg border border-indigo-100 space-y-3">
                <h4 class="font-bold text-xs text-indigo-950">Compensation & Remuneration Defaults</h4>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Salary Payment Method <span class="text-rose-500">*</span></label>
                        <select id="pos-salary-method" name="salary_method" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white" required onchange="onSalaryMethodChange(this.value)">
                            <option value="fixed_salary">Method 1 — Fixed Salary</option>
                            <option value="commission_only">Method 2 — Commission Only</option>
                            <option value="basic_plus_commission">Method 3 — Basic Salary + Commission</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Default Monthly Basic (LKR) <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <span class="absolute left-2.5 top-2 text-gray-400 font-mono">Rs.</span>
                            <input type="number" step="1000" min="0" id="pos-default-basic" name="default_basic_salary" value="100000" class="w-full text-xs border border-gray-300 rounded-lg p-2 pl-9 font-mono font-bold" required>
                        </div>
                    </div>
                </div>

                <div class="border-t border-indigo-100 pt-3">
                    <div class="flex items-center justify-between mb-2">
                        <label class="inline-flex items-center gap-2 cursor-pointer font-semibold text-gray-800">
                            <input type="checkbox" id="pos-commission-enabled" name="commission_enabled" value="1" checked onchange="toggleCommissionFields(this.checked)" class="rounded text-indigo-900 focus:ring-navy">
                            <span>Enable Commission For This Position</span>
                        </label>
                    </div>

                    <div id="pos-commission-options" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Default Commission Rate (%)</label>
                            <div class="relative">
                                <input type="number" step="0.5" min="0" max="100" id="pos-default-rate" name="default_commission_rate" value="30.00" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono pr-7">
                                <span class="absolute right-2.5 top-2 text-gray-400 font-bold">%</span>
                            </div>
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Commission Calculation Basis</label>
                            <select id="pos-commission-basis" name="commission_basis" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                                <option value="personal_service">A. Personal Service Commission</option>
                                <option value="personal_product">B. Personal Product Sales Commission</option>
                                <option value="branch_sales">C. Branch Sales Commission</option>
                                <option value="fixed_per_service">D. Fixed Commission Per Service</option>
                                <option value="tiered">E. Tiered Volume Commission</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="border-t border-indigo-100 pt-3 flex flex-wrap items-center justify-between gap-3">
                    <label class="inline-flex items-center gap-2 cursor-pointer font-medium text-gray-800">
                        <input type="checkbox" id="pos-overtime-eligible" name="overtime_eligible" value="1" class="rounded text-indigo-900 focus:ring-navy">
                        <span>Eligible for Approved Overtime</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <span class="text-gray-500">Multiplier:</span>
                        <input type="number" step="0.1" min="1.0" max="3.0" id="pos-overtime-multiplier" name="overtime_rate_multiplier" value="1.5" class="w-20 text-xs border border-gray-300 rounded-lg p-1.5 font-mono">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Position Status</label>
                    <select id="pos-status" name="status" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>

            <div class="pt-4 border-t border-gray-200 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('job-position-form-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs bg-[#161E54]">
                    Save Job Position
                </button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
    <script>
        function filterPositions() {
            const query = (document.getElementById('position-search-input')?.value || '').toLowerCase();
            document.querySelectorAll('.position-card').forEach(card => {
                const name = card.dataset.name || '';
                const match = !query || name.includes(query);
                card.style.display = match ? 'flex' : 'none';
            });
        }

        function filterDepartment(dept, btn) {
            document.querySelectorAll('.dept-filter-btn').forEach(b => {
                b.className = 'dept-filter-btn px-2.5 py-1 rounded-md font-medium text-gray-600 hover:bg-gray-100';
            });
            btn.className = 'dept-filter-btn px-2.5 py-1 rounded-md font-semibold bg-[#161E54] text-white';

            document.querySelectorAll('.position-card').forEach(card => {
                const cardDept = card.dataset.dept || '';
                const match = (dept === 'all' || cardDept === dept);
                card.style.display = match ? 'flex' : 'none';
            });
        }

        function onSalaryMethodChange(method) {
            const basicInput = document.getElementById('pos-default-basic');
            const commCheckbox = document.getElementById('pos-commission-enabled');
            if (method === 'commission_only') {
                if (basicInput) basicInput.value = '0';
                if (commCheckbox) commCheckbox.checked = true;
                toggleCommissionFields(true);
            } else if (method === 'fixed_salary') {
                if (commCheckbox) commCheckbox.checked = false;
                toggleCommissionFields(false);
            } else {
                if (commCheckbox) commCheckbox.checked = true;
                toggleCommissionFields(true);
            }
        }

        function toggleCommissionFields(enabled) {
            const box = document.getElementById('pos-commission-options');
            if (box) {
                box.style.display = enabled ? 'grid' : 'none';
            }
        }

        function openCreatePositionModal() {
            const form = document.getElementById('job-position-form');
            form.action = "{{ route('operations.job-positions.store') }}";
            document.getElementById('position-method-spoof').innerHTML = '';
            document.getElementById('pos-name').value = '';
            document.getElementById('pos-department').value = 'Hair Services';
            document.getElementById('pos-description').value = '';
            document.getElementById('pos-salary-method').value = 'basic_plus_commission';
            document.getElementById('pos-default-basic').value = '100000';
            document.getElementById('pos-commission-enabled').checked = true;
            document.getElementById('pos-default-rate').value = '30.00';
            document.getElementById('pos-commission-basis').value = 'personal_service';
            document.getElementById('pos-overtime-eligible').checked = true;
            document.getElementById('pos-overtime-multiplier').value = '1.5';
            document.getElementById('pos-status').value = 'active';
            toggleCommissionFields(true);
            window.openModal('job-position-form-modal');
        }

        function openEditPositionModal(pos) {
            const form = document.getElementById('job-position-form');
            form.action = `/operations/job-positions/${pos.id}`;
            document.getElementById('position-method-spoof').innerHTML = '@method("PUT")';
            document.getElementById('pos-name').value = pos.name;
            document.getElementById('pos-department').value = pos.department;
            document.getElementById('pos-description').value = pos.description || '';
            document.getElementById('pos-salary-method').value = pos.salary_method;
            document.getElementById('pos-default-basic').value = pos.default_basic_salary;
            document.getElementById('pos-commission-enabled').checked = pos.commission_enabled;
            document.getElementById('pos-default-rate').value = pos.default_commission_rate;
            document.getElementById('pos-commission-basis').value = pos.commission_basis;
            document.getElementById('pos-overtime-eligible').checked = pos.overtime_eligible;
            document.getElementById('pos-overtime-multiplier').value = pos.overtime_rate_multiplier;
            document.getElementById('pos-status').value = pos.status;
            toggleCommissionFields(pos.commission_enabled);
            window.openModal('job-position-form-modal');
        }
    </script>
    @endpush
</x-layouts.app>
