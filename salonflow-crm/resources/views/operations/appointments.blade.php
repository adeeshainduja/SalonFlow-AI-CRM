<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Appointments Directory</x-slot>

    <x-page-header title="Appointments Management" subtitle="Manage client bookings, staff allocation, and scheduling statuses">
        <x-slot name="actions">
            <button type="button" onclick="window.exportTableToCSV('appointments-table', 'appointments-report.csv')" class="btn-secondary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export CSV
            </button>
            <button type="button" onclick="window.openModal('quick-modal-appointment')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> New Appointment
            </button>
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
                    @foreach($appointments as $apt)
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
                                ${{ number_format($apt['price'], 2) }}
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
                                <button type="button" onclick="viewAppointmentDrawer('{{ $apt['code'] }}', '{{ $apt['customer_name'] }}', '{{ $apt['service'] }}', '{{ $apt['staff'] }}', '{{ $apt['time'] }}', '{{ $apt['status'] }}')"
                                        class="p-1 rounded text-gray-500 hover:text-navy hover:bg-gray-100" title="View Details">
                                    <x-icon name="dashboard" class="w-4 h-4" />
                                </button>
                                <button type="button" onclick="cancelAppointmentDemo('{{ $apt['code'] }}')"
                                        class="p-1 rounded text-gray-400 hover:text-rose-600 hover:bg-rose-50" title="Cancel Booking">
                                    <x-icon name="x" class="w-4 h-4" />
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Appointment View & Edit Modal -->
    <x-modal id="appointment-modal" title="Manage Appointment" maxWidth="max-w-lg" subtitle="Inspect, update notes, or reschedule booking">
        <div class="space-y-3 text-xs">
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-200 space-y-2">
                <div class="flex justify-between font-mono"><span class="text-gray-500">Code:</span> <strong id="modal-apt-code">APT-2026-101</strong></div>
                <div class="flex justify-between"><span class="text-gray-500">Customer:</span> <strong id="modal-apt-cust">Sarah Jenkins</strong></div>
                <div class="flex justify-between"><span class="text-gray-500">Service:</span> <span id="modal-apt-svc">Signature Balayage</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Stylist:</span> <span id="modal-apt-staff">Marcus Vance</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Time:</span> <span id="modal-apt-time">10:00 AM - 12:30 PM</span></div>
                <div class="flex justify-between items-center"><span class="text-gray-500">Status:</span> <span id="modal-apt-status"></span></div>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Update Status</label>
                <select id="modal-status-update" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                    <option value="Confirmed">Confirmed</option>
                    <option value="Checked In">Checked In</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Completed">Completed</option>
                    <option value="Cancelled">Cancelled</option>
                    <option value="No Show">No Show</option>
                </select>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Staff Treatment Notes</label>
                <textarea rows="3" class="w-full text-xs border border-gray-300 rounded-lg p-2" placeholder="Formula notes, toning level, scalp sensitivity comments..."></textarea>
            </div>
        </div>
        <x-slot name="footer">
            <button type="button" onclick="window.closeModal('appointment-modal')" class="btn-secondary text-xs">Cancel</button>
            <button type="button" onclick="saveAppointmentUpdate()" class="btn-primary text-xs">Save Changes</button>
        </x-slot>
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

        function viewAppointmentDrawer(code, cust, svc, staff, time, status) {
            document.getElementById('modal-apt-code').innerText = code;
            document.getElementById('modal-apt-cust').innerText = cust;
            document.getElementById('modal-apt-svc').innerText = svc;
            document.getElementById('modal-apt-staff').innerText = staff;
            document.getElementById('modal-apt-time').innerText = time;
            document.getElementById('modal-apt-status').innerText = status;
            document.getElementById('modal-status-update').value = status;
            window.openModal('appointment-modal');
        }

        function saveAppointmentUpdate() {
            window.closeModal('appointment-modal');
            window.showToast('Appointment record updated successfully!', 'success');
        }

        function cancelAppointmentDemo(code) {
            if (confirm(`Are you sure you want to cancel booking ${code}?`)) {
                window.showToast(`Booking ${code} marked as Cancelled`, 'warning');
            }
        }
    </script>
    @endpush
</x-layouts.app>
