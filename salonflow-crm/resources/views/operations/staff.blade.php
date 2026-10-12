<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Staff Management & Roster</x-slot>

    <x-page-header title="Staff & Stylist Management" subtitle="Employee profiles, schedules, service qualifications, commissions, and live attendance">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('leave-request-modal')" class="btn-secondary text-xs">
                Request Leave / Shift Swap
            </button>
            <button type="button" onclick="window.openModal('add-staff-modal')" class="btn-primary text-xs">
                <x-icon name="user-plus" class="w-3.5 h-3.5" /> Add Employee
            </button>
        </x-slot>
    </x-page-header>

    <!-- Staff Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 mb-6">
        @foreach($staff as $s)
            <div class="salon-card p-5 flex flex-col justify-between">
                <div>
                    <!-- Card Top Header -->
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-full bg-navy text-white font-bold text-sm flex items-center justify-center border-2 border-white shadow-xs">
                                {{ $s['initials'] }}
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-gray-900">{{ $s['name'] }}</h3>
                                <p class="text-xs text-indigo-700 font-medium">{{ $s['role'] }}</p>
                            </div>
                        </div>
                        <x-status-badge :status="$s['status']" />
                    </div>

                    <!-- Contact & Branch -->
                    <div class="space-y-1 text-xs text-gray-500 py-2 border-t border-b border-gray-100">
                        <div class="flex justify-between">
                            <span>Branch:</span> <strong class="text-gray-800">{{ $s['branch_name'] }}</strong>
                        </div>
                        <div class="flex justify-between">
                            <span>Email:</span> <span class="text-gray-700">{{ $s['email'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Rating:</span> <span class="font-bold text-amber-600">★ {{ $s['rating'] }} ({{ $s['reviews_count'] }} reviews)</span>
                        </div>
                    </div>

                    <!-- Performance snapshot -->
                    <div class="grid grid-cols-3 gap-2 my-3 text-center">
                        <div class="bg-gray-50 p-2 rounded border border-gray-100">
                            <span class="text-[10px] text-gray-400 block">Today's Sales</span>
                            <span class="text-xs font-bold text-gray-900 font-mono">${{ number_format($s['today_revenue'], 0) }}</span>
                        </div>
                        <div class="bg-gray-50 p-2 rounded border border-gray-100">
                            <span class="text-[10px] text-gray-400 block">Appointments</span>
                            <span class="text-xs font-bold text-gray-900 font-mono">{{ $s['today_appointments'] }}</span>
                        </div>
                        <div class="bg-gray-50 p-2 rounded border border-gray-100">
                            <span class="text-[10px] text-gray-400 block">Commission</span>
                            <span class="text-xs font-bold text-emerald-700 font-mono">{{ $s['commission_rate'] }}%</span>
                        </div>
                    </div>
                </div>

                <!-- Footer Action -->
                <div class="pt-3 border-t border-gray-100 flex items-center justify-between">
                    <span class="text-[11px] text-gray-400">Utilization: <strong class="text-gray-800 font-mono">{{ $s['utilization'] }}%</strong></span>
                    <button type="button" onclick="viewStaffProfileDemo('{{ $s['name'] }}', '{{ $s['role'] }}', '{{ $s['commission_rate'] }}%')"
                            class="btn-secondary text-[11px] px-2.5 py-1">
                        View Schedule & Roster →
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Staff Profile & Schedule Modal -->
    <x-modal id="staff-profile-modal" title="Employee Profile & Roster" maxWidth="max-w-lg" subtitle="Weekly work hours, commissions, and qualifications">
        <div class="space-y-3 text-xs">
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-200">
                <h4 id="staff-modal-name" class="font-bold text-sm text-gray-900">Elena Rostova</h4>
                <p id="staff-modal-role" class="text-indigo-700 font-medium">Master Stylist & Art Director</p>
                <p class="text-gray-500 mt-1">Base Commission: <strong id="staff-modal-comm" class="text-emerald-700 font-mono">35%</strong></p>
            </div>

            <div>
                <span class="font-bold text-gray-900 block mb-1">Weekly Standard Working Shifts</span>
                <div class="space-y-1 font-mono text-[11px]">
                    <div class="flex justify-between p-1.5 bg-gray-50 rounded"><span>Monday:</span> <span class="text-gray-700 font-bold">09:00 AM - 05:30 PM</span></div>
                    <div class="flex justify-between p-1.5 bg-gray-50 rounded"><span>Tuesday:</span> <span class="text-gray-700 font-bold">09:00 AM - 05:30 PM</span></div>
                    <div class="flex justify-between p-1.5 bg-gray-50 rounded"><span>Wednesday:</span> <span class="text-gray-700 font-bold">09:00 AM - 05:30 PM</span></div>
                    <div class="flex justify-between p-1.5 bg-gray-50 rounded"><span>Thursday:</span> <span class="text-gray-700 font-bold">10:00 AM - 07:00 PM</span></div>
                    <div class="flex justify-between p-1.5 bg-gray-50 rounded"><span>Friday:</span> <span class="text-gray-700 font-bold">10:00 AM - 07:00 PM</span></div>
                    <div class="flex justify-between p-1.5 bg-rose-50 rounded text-rose-800"><span>Saturday & Sunday:</span> <span>Rostered Off</span></div>
                </div>
            </div>
        </div>
        <x-slot name="footer">
            <button type="button" onclick="window.closeModal('staff-profile-modal')" class="btn-secondary text-xs">Close</button>
            <button type="button" onclick="window.closeModal('staff-profile-modal'); window.showToast('Schedule adjustment saved demo', 'success');" class="btn-primary text-xs">
                Edit Schedule
            </button>
        </x-slot>
    </x-modal>

    <!-- Add Staff Modal -->
    <x-modal id="add-staff-modal" title="Add New Employee" maxWidth="max-w-md" subtitle="Onboard staff member to salon branch">
        <form onsubmit="event.preventDefault(); window.closeModal('add-staff-modal'); window.showToast('Staff profile onboarded!', 'success');" class="space-y-3">
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">First Name</label>
                    <input type="text" placeholder="First name" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Last Name</label>
                    <input type="text" placeholder="Last name" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Job Title / Specialty</label>
                <input type="text" placeholder="e.g. Balayage Color Specialist" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Assigned Branch</label>
                    <select class="w-full text-xs border border-gray-300 rounded-lg p-2">
                        <option>Alpha Downtown Flagship</option>
                        <option>Alpha Uptown Boutique</option>
                        <option>Alpha Westside Spa Retreat</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Commission %</label>
                    <input type="number" placeholder="30" value="30" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('add-staff-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Employee</button>
            </div>
        </form>
    </x-modal>

    <!-- Leave Request Modal -->
    <x-modal id="leave-request-modal" title="Staff Leave & Time Off Request" maxWidth="max-w-md" subtitle="Submit planned vacation or medical leave">
        <form onsubmit="event.preventDefault(); window.closeModal('leave-request-modal'); window.showToast('Leave request submitted to owner!', 'success');" class="space-y-3">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Employee</label>
                <select class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                    @foreach($staff as $s)
                        <option value="{{ $s['id'] }}">{{ $s['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Start Date</label>
                    <input type="date" value="{{ date('Y-m-d') }}" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">End Date</label>
                    <input type="date" value="{{ date('Y-m-d', strtotime('+3 days')) }}" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Reason for Leave</label>
                <textarea rows="2" placeholder="Vacation, conference, personal leave..." class="w-full text-xs border border-gray-300 rounded-lg p-2" required></textarea>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('leave-request-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Submit Request</button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
    <script>
        function viewStaffProfileDemo(name, role, comm) {
            document.getElementById('staff-modal-name').innerText = name;
            document.getElementById('staff-modal-role').innerText = role;
            document.getElementById('staff-modal-comm').innerText = comm;
            window.openModal('staff-profile-modal');
        }
    </script>
    @endpush
</x-layouts.app>
