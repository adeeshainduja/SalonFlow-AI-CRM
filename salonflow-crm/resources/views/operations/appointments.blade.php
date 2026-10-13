<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Appointments Directory</x-slot>

    <x-page-header title="Appointments Management" subtitle="Manage client bookings, staff allocation, and scheduling statuses">
        <x-slot name="actions">
            @if(auth()->user()?->hasPermission('appointments.export'))
            <button type="button" onclick="window.exportTableToCSV('appointments-table', 'appointments-report.csv')" class="btn-secondary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export CSV
            </button>
            @endif
            @if(auth()->user()?->hasPermission('appointments.create'))
            <button type="button" onclick="window.openModal('quick-modal-appointment')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> New Appointment
            </button>
            @endif
        </x-slot>
    </x-page-header>

    <!-- Filter Bar -->
    <div class="salon-card p-4 mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
            <!-- Search -->
            <div class="relative">
                <x-icon name="search" class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" />
                <input type="text" id="apt-search-input" placeholder="Search customer or code..." oninput="filterAppointmentsTable()"
                       class="w-full pl-9 pr-3 py-2 border border-gray-200 rounded-lg bg-gray-50 focus:bg-white focus:ring-1 focus:ring-navy">
            </div>

            <!-- Status Filter -->
            <div>
                <select id="apt-status-filter" onchange="filterAppointmentsTable()" class="w-full border border-gray-200 rounded-lg p-2 bg-white font-medium">
                    <option value="all">All Statuses</option>
                    <option value="Confirmed">Confirmed</option>
                    <option value="Checked In">Checked In</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Completed">Completed</option>
                    <option value="Pending">Pending</option>
                    <option value="Cancelled">Cancelled</option>
                    <option value="No Show">No Show</option>
                </select>
            </div>

            <!-- Staff Filter -->
            <div>
                <select id="apt-staff-filter" onchange="filterAppointmentsTable()" class="w-full border border-gray-200 rounded-lg p-2 bg-white font-medium">
                    <option value="all">All Staff Members</option>
                    @foreach($staff as $s)
                        <option value="{{ $s['name'] }}">{{ $s['name'] }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Booking Source -->
            <div>
                <select id="apt-source-filter" onchange="filterAppointmentsTable()" class="w-full border border-gray-200 rounded-lg p-2 bg-white font-medium">
                    <option value="all">All Booking Channels</option>
                    <option value="AI Call Agent">AI Call Agent</option>
                    <option value="AI Receptionist">AI Receptionist</option>
                    <option value="AI Chat Agent">AI Chat Agent</option>
                    <option value="Online Portal">Online Portal</option>
                    <option value="Reception POS">Reception POS</option>
                    <option value="Walk-in">Walk-in</option>
                </select>
            </div>

            <!-- Date Picker -->
            <div>
                <input type="date" value="{{ date('Y-m-d') }}" onchange="window.showToast('Filtering for selected date...', 'info')"
                       class="w-full border border-gray-200 rounded-lg p-2 bg-white text-xs">
            </div>
        </div>
    </div>

    <!-- Appointments Table -->
    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table id="appointments-table" class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Booking Code</th>
                        <th class="px-5 py-3.5">Customer</th>
                        <th class="px-5 py-3.5">Service & Room</th>
                        <th class="px-5 py-3.5">Staff</th>
                        <th class="px-5 py-3.5">Scheduled Slot</th>
                        <th class="px-5 py-3.5">Price</th>
                        <th class="px-5 py-3.5">Channel</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="appointments-tbody" class="divide-y divide-gray-100 text-gray-700">
                    @forelse($appointments as $apt)
                        <tr class="apt-row hover:bg-gray-50/75 transition-colors"
                            data-customer="{{ strtolower($apt['customer_name']) }}"
                            data-code="{{ strtolower($apt['code']) }}"
                            data-status="{{ $apt['status'] }}"
                            data-staff="{{ $apt['staff'] }}"
                            data-source="{{ $apt['booking_source'] }}">
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-navy">
                                {{ $apt['code'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <p class="font-bold text-gray-900">{{ $apt['customer_name'] }}</p>
                                <p class="text-[11px] text-gray-400">{{ $apt['customer_phone'] }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-gray-900">{{ $apt['service'] }}</p>
                                <p class="text-[11px] text-gray-500">{{ $apt['room'] }} ({{ $apt['duration'] }})</p>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-medium text-gray-800">
                                {{ $apt['staff'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="font-bold text-gray-900">{{ $apt['date'] }}</span>
                                <span class="block text-[11px] text-gray-500 font-mono">{{ $apt['time'] }}</span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-gray-900 font-mono">
                                @currency($apt['price'])
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="text-[10px] bg-gray-100 text-gray-700 px-2 py-0.5 rounded font-medium border border-gray-200">
                                    {{ $apt['booking_source'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$apt['status']" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1">
                                @if(auth()->user()?->hasPermission('appointments.edit'))
                                <button type="button" onclick="openEditAppointmentModal({{ $apt['id'] }}, '{{ $apt['code'] }}', '{{ $apt['staff_id'] ?? '' }}', '{{ $apt['raw_date'] ?? '' }}', '{{ $apt['raw_time'] ?? '' }}', '{{ $apt['raw_status'] ?? '' }}', '{{ addslashes($apt['notes'] ?? '') }}')"
                                        class="p-1 rounded text-gray-500 hover:text-navy hover:bg-gray-100" title="Edit / Reschedule">
                                    <x-icon name="edit" class="w-4 h-4" />
                                </button>
                                @endif
                                <button type="button" onclick="viewAppointmentDrawer({{ $apt['id'] }}, '{{ $apt['code'] }}', '{{ addslashes($apt['customer_name']) }}', '{{ addslashes($apt['service']) }}', '{{ addslashes($apt['staff']) }}', '{{ $apt['time'] }}', '{{ $apt['status'] }}')"
                                        class="p-1 rounded text-gray-500 hover:text-navy hover:bg-gray-100" title="View Details">
                                    <x-icon name="dashboard" class="w-4 h-4" />
                                </button>
                                @if(auth()->user()?->hasPermission('appointments.delete'))
                                <button type="button" onclick="cancelAppointment({{ $apt['id'] }}, '{{ $apt['code'] }}')"
                                        class="p-1 rounded text-gray-400 hover:text-rose-600 hover:bg-rose-50" title="Cancel Booking">
                                    <x-icon name="x" class="w-4 h-4" />
                                </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-12 text-center">
                                <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-gray-100 flex items-center justify-center text-xl text-gray-400">📅</div>
                                <p class="text-xs font-semibold text-gray-900 mb-1">No appointments scheduled.</p>
                                <p class="text-[11px] text-gray-500 mb-4 max-w-sm mx-auto">Book your first client appointment or schedule visits directly on the calendar.</p>
                                @if(auth()->user()?->hasPermission('appointments.create'))
                                <button type="button" onclick="window.openModal('quick-modal-appointment')" class="btn-primary text-xs">
                                    <span>➕</span> New Appointment
                                </button>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Appointment View & Edit Modal -->
    <x-modal id="appointment-modal" title="Manage Appointment" maxWidth="max-w-lg" subtitle="Inspect, update notes, or update booking status">
        <form id="appointment-status-form" method="POST" action="" class="space-y-3 text-xs">
            @csrf
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-200 space-y-2">
                <div class="flex justify-between font-mono"><span class="text-gray-500">Code:</span> <strong id="modal-apt-code">APT-2026-101</strong></div>
                <div class="flex justify-between"><span class="text-gray-500">Customer:</span> <strong id="modal-apt-cust">Walk-in Guest</strong></div>
                <div class="flex justify-between"><span class="text-gray-500">Service:</span> <span id="modal-apt-svc">General Service</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Stylist:</span> <span id="modal-apt-staff">Specialist</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Time:</span> <span id="modal-apt-time">10:00 AM</span></div>
                <div class="flex justify-between items-center"><span class="text-gray-500">Current Status:</span> <span id="modal-apt-status" class="font-bold"></span></div>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Update Status</label>
                <select name="status" id="modal-status-update" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                    <option value="confirmed">Confirmed</option>
                    <option value="checked_in">Checked In</option>
                    <option value="in_service">In Service</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="no_show">No Show</option>
                </select>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Reason / Notes</label>
                <textarea name="reason" rows="2" class="w-full text-xs border border-gray-300 rounded-lg p-2" placeholder="Status change comment or treatment notes..."></textarea>
            </div>

            <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                <button type="button" onclick="window.closeModal('appointment-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Status</button>
            </div>
        </form>
    </x-modal>

    <!-- Edit / Reschedule Appointment Modal -->
    <x-modal id="edit-appointment-modal" title="Edit / Reschedule Appointment" maxWidth="max-w-lg" subtitle="Update stylist allocation, appointment date, time slot, and treatment notes">
        <form id="edit-appointment-form" method="POST" action="" class="space-y-3.5 text-xs">
            @csrf
            @method('PUT')
            
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-200 flex justify-between items-center font-mono text-xs">
                <span class="text-gray-500 font-sans font-medium">Booking Code:</span>
                <strong id="edit-modal-code" class="text-navy font-bold text-sm"></strong>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Assigned Stylist / Specialist</label>
                <select name="staff_id" id="edit-apt-staff-id" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white focus:ring-1 focus:ring-navy">
                    <option value="">No change / Any Stylist</option>
                    @foreach($staff as $st)
                        <option value="{{ $st['id'] }}">{{ $st['name'] }} ({{ $st['category'] ?? 'Stylist' }})</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Appointment Date</label>
                    <input type="date" name="date" id="edit-apt-date" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Scheduled Time</label>
                    <input type="time" name="time" id="edit-apt-time" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Booking Status</label>
                <select name="status" id="edit-apt-status" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white focus:ring-1 focus:ring-navy">
                    <option value="confirmed">Confirmed</option>
                    <option value="checked_in">Checked In</option>
                    <option value="in_service">In Service</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="no_show">No Show</option>
                </select>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Notes / Special Instructions</label>
                <textarea name="notes" id="edit-apt-notes" rows="2" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" placeholder="Special requirements, treatment notes..."></textarea>
            </div>

            <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                <button type="button" onclick="window.closeModal('edit-appointment-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Changes</button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
    <script>
        function filterAppointmentsTable() {
            const search = document.getElementById('apt-search-input').value.toLowerCase().trim();
            const status = document.getElementById('apt-status-filter').value;
            const staff = document.getElementById('apt-staff-filter').value;
            const source = document.getElementById('apt-source-filter').value;

            document.querySelectorAll('.apt-row').forEach(row => {
                const customer = row.getAttribute('data-customer');
                const code = row.getAttribute('data-code');
                const rowStatus = row.getAttribute('data-status');
                const rowStaff = row.getAttribute('data-staff');
                const rowSource = row.getAttribute('data-source');

                const matchSearch = !search || customer.includes(search) || code.includes(search);
                const matchStatus = status === 'all' || rowStatus === status;
                const matchStaff = staff === 'all' || rowStaff === staff;
                const matchSource = source === 'all' || rowSource === source;

                if (matchSearch && matchStatus && matchStaff && matchSource) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        function openEditAppointmentModal(id, code, staffId, date, time, status, notes) {
            document.getElementById('edit-modal-code').innerText = code;
            document.getElementById('edit-apt-staff-id').value = staffId || '';
            document.getElementById('edit-apt-date').value = date || '';
            document.getElementById('edit-apt-time').value = time || '';
            document.getElementById('edit-apt-status').value = status || 'confirmed';
            document.getElementById('edit-apt-notes').value = notes || '';
            document.getElementById('edit-appointment-form').action = `/operations/appointments/${id}`;
            window.openModal('edit-appointment-modal');
        }

        function viewAppointmentDrawer(id, code, cust, svc, staff, time, status) {
            document.getElementById('modal-apt-code').innerText = code;
            document.getElementById('modal-apt-cust').innerText = cust;
            document.getElementById('modal-apt-svc').innerText = svc;
            document.getElementById('modal-apt-staff').innerText = staff;
            document.getElementById('modal-apt-time').innerText = time;
            document.getElementById('modal-apt-status').innerText = status;
            document.getElementById('modal-status-update').value = status.toLowerCase().replace(' ', '_');
            document.getElementById('appointment-status-form').action = `/operations/appointments/${id}/status`;
            window.openModal('appointment-modal');
        }

        function cancelAppointment(id, code) {
            if (confirm(`Are you sure you want to cancel booking ${code}?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `/operations/appointments/${id}/status`;
                form.innerHTML = `
                    <input type="hidden" name="_token" value="${document.querySelector('meta[name="csrf-token"]').getAttribute('content')}">
                    <input type="hidden" name="status" value="cancelled">
                    <input type="hidden" name="reason" value="Cancelled by receptionist">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
    @endpush
</x-layouts.app>
