<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Customer Directory</x-slot>

    <x-page-header title="Customer Directory" subtitle="Comprehensive client profiles, VIP tiers, loyalty points, and treatment records">
        <x-slot name="actions">
            <button type="button" onclick="window.exportTableToCSV('customers-table', 'salon-customers.csv')" class="btn-secondary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export Clients
            </button>
            <button type="button" onclick="window.openModal('quick-modal-customer')" class="btn-primary text-xs">
                <x-icon name="user-plus" class="w-3.5 h-3.5" /> New Customer
            </button>
        </x-slot>
    </x-page-header>

    <!-- Search & Membership Filter Bar -->
    <div class="salon-card p-4 mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
            <div class="relative flex-1 max-w-md">
                <x-icon name="search" class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" />
                <input type="text" id="cust-search" placeholder="Search by name, phone, or email..." oninput="filterCustomers()"
                       class="w-full pl-9 pr-3 py-2 border border-gray-200 rounded-lg bg-gray-50 focus:bg-white focus:ring-1 focus:ring-navy">
            </div>

            <div class="flex items-center gap-2">
                <select id="cust-tier-filter" onchange="filterCustomers()" class="border border-gray-200 rounded-lg p-2 bg-white text-xs font-medium">
                    <option value="all">All Membership Tiers</option>
                    <option value="VIP Diamond">VIP Diamond</option>
                    <option value="Platinum Glam">Platinum Glam</option>
                    <option value="Gold Glow">Gold Glow</option>
                    <option value="Silver Care">Silver Care</option>
                    <option value="Standard">Standard</option>
                    <option value="First Visit">First Visit</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Customer Directory Table -->
    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table id="customers-table" class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Customer Name</th>
                        <th class="px-5 py-3.5">Contact Details</th>
                        <th class="px-5 py-3.5">Membership Tier</th>
                        <th class="px-5 py-3.5">Loyalty Points</th>
                        <th class="px-5 py-3.5">Visits</th>
                        <th class="px-5 py-3.5">Total Spend</th>
                        <th class="px-5 py-3.5">Preferred Stylist</th>
                        <th class="px-5 py-3.5">Last Visit</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($customers as $c)
                        <tr class="cust-row hover:bg-gray-50/75 transition-colors cursor-pointer"
                            data-name="{{ strtolower($c['name']) }}"
                            data-phone="{{ strtolower($c['phone']) }}"
                            data-email="{{ strtolower($c['email']) }}"
                            data-tier="{{ $c['membership'] }}"
                            onclick="openCustomerProfile({{ json_encode($c) }})">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full bg-navy text-white font-bold text-xs flex items-center justify-center">
                                        {{ substr($c['name'], 0, 1) }}
                                    </div>
                                    <div>
                                        <p class="font-bold text-gray-900">{{ $c['name'] }}</p>
                                        <p class="text-[11px] text-gray-400">{{ $c['email'] }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-600">
                                {{ $c['phone'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$c['membership']" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-indigo-700">
                                {{ number_format($c['loyalty_points']) }} pts
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-900">
                                {{ $c['total_visits'] }} visits
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-gray-900">
                                @currency($c['total_spend'])
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-800 font-medium">
                                {{ $c['preferred_staff'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-500 font-mono text-[11px]">
                                {{ $c['last_visit'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1.5">
                                <button type="button" onclick="event.stopPropagation(); openEditCustomerModal({{ json_encode($c) }})" class="btn-secondary text-[11px] px-2 py-1">
                                    Edit
                                </button>
                                <button type="button" class="btn-secondary text-[11px] px-2 py-1">
                                    Profile →
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-12 text-center">
                                <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-gray-100 flex items-center justify-center text-xl text-gray-400">👤</div>
                                <p class="text-xs font-semibold text-gray-900 mb-1">No customers yet. Add your first customer.</p>
                                <p class="text-[11px] text-gray-500 mb-4 max-w-sm mx-auto">Create client profiles to track appointment history, custom preferences, and loyalty points.</p>
                                <button type="button" onclick="window.openModal('quick-modal-customer')" class="btn-primary text-xs">
                                    <span>➕</span> Add Customer
                                </button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(isset($paginator) && $paginator->hasPages())
            <div class="px-5 py-3 border-t border-gray-100 flex items-center justify-between text-xs bg-gray-50/50">
                <span class="text-gray-500 font-medium">Showing {{ $paginator->firstItem() }} to {{ $paginator->lastItem() }} of {{ $paginator->total() }} clients</span>
                <div>
                    {{ $paginator->links() }}
                </div>
            </div>
        @endif
    </div>

    <!-- Customer Profile Full Drawer / Modal -->
    <x-modal id="customer-profile-modal" title="Client Profile & Treatment Records" maxWidth="max-w-2xl" subtitle="Detailed visit history and formula preferences">
        <div class="space-y-4 text-xs">
            <!-- Client Header Overview -->
            <div class="p-4 bg-gray-50 rounded-xl border border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-full bg-navy text-white text-base font-bold flex items-center justify-center">
                        <span id="prof-avatar-letter">C</span>
                    </div>
                    <div>
                        <h3 id="prof-name" class="text-base font-bold text-gray-900">Client Profile</h3>
                        <p id="prof-contact" class="text-gray-500 text-[11px]">—</p>
                    </div>
                </div>
                <div class="text-right">
                    <span id="prof-badge" class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                        Standard
                    </span>
                    <p class="text-[11px] text-gray-500 mt-1">Loyalty: <strong id="prof-points" class="font-mono text-indigo-700">0</strong> pts</p>
                </div>
            </div>

            <!-- Profile Tabs (Visits, Formulas, Purchase History) -->
            <div class="border-b border-gray-200 flex gap-4 text-xs font-semibold">
                <button type="button" onclick="setProfileTab('history', this)" class="prof-tab-btn pb-2 border-b-2 border-navy text-navy">Visit History</button>
                <button type="button" onclick="setProfileTab('treatment', this)" class="prof-tab-btn pb-2 text-gray-400 hover:text-gray-700">Treatment Records & Formulas</button>
                <button type="button" onclick="setProfileTab('purchases', this)" class="prof-tab-btn pb-2 text-gray-400 hover:text-gray-700">Retail Purchases</button>
            </div>

            <!-- Tab 1: Visit History -->
            <div id="prof-tab-history" class="space-y-2">
                <div class="p-4 text-center text-gray-400 text-xs">
                    No visit history recorded yet.
                </div>
            </div>

            <!-- Tab 2: Treatment Records & Formulas -->
            <div id="prof-tab-treatment" class="hidden space-y-3">
                <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg">
                    <span class="font-bold text-gray-800 block mb-1">Color Formulation & Technical Notes</span>
                    <p class="text-xs text-gray-500">
                        No formulation notes recorded for this client.
                    </p>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Allergies & Sensitivities</label>
                    <p id="prof-notes" class="text-xs text-gray-600 bg-gray-50 p-2.5 rounded border border-gray-200">
                        None reported.
                    </p>
                </div>
            </div>

            <!-- Tab 3: Retail Purchases -->
            <div id="prof-tab-purchases" class="hidden space-y-2">
                <div class="p-4 text-center text-gray-400 text-xs">
                    No purchase transactions recorded yet.
                </div>
            </div>
        </div>

        <x-slot name="footer">
            <button type="button" onclick="window.closeModal('customer-profile-modal')" class="btn-secondary text-xs">Close</button>
            <button type="button" onclick="window.closeModal('customer-profile-modal'); window.openModal('quick-modal-appointment');" class="btn-primary text-xs">
                Book for Client →
            </button>
        </x-slot>
    </x-modal>

    <!-- Edit Customer Modal -->
    <x-modal id="edit-customer-modal" title="Edit Customer Profile" maxWidth="max-w-md" subtitle="Update client personal details, contact information, and preferences">
        <form id="edit-customer-form" method="POST" class="space-y-3 text-xs">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">First Name <span class="text-rose-500">*</span></label>
                    <input type="text" id="edit-cust-fname" name="first_name" required class="w-full p-2 border border-gray-300 rounded-lg text-xs">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Last Name <span class="text-rose-500">*</span></label>
                    <input type="text" id="edit-cust-lname" name="last_name" required class="w-full p-2 border border-gray-300 rounded-lg text-xs">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Mobile Number (+94) <span class="text-rose-500">*</span></label>
                    <input type="tel" id="edit-cust-phone" name="phone" required placeholder="077 123 4567" class="w-full p-2 border border-gray-300 rounded-lg text-xs font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Alternative Phone</label>
                    <input type="tel" id="edit-cust-alt-phone" name="alt_phone" placeholder="011 234 5678" class="w-full p-2 border border-gray-300 rounded-lg text-xs font-mono">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Email Address</label>
                <input type="email" id="edit-cust-email" name="email" placeholder="client@example.lk" class="w-full p-2 border border-gray-300 rounded-lg text-xs">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Address Line</label>
                <input type="text" id="edit-cust-address" name="address" placeholder="Premises / Street name" class="w-full p-2 border border-gray-300 rounded-lg text-xs">
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">City / Town</label>
                    <input type="text" id="edit-cust-city" name="city" placeholder="e.g. Colombo 03" class="w-full p-2 border border-gray-300 rounded-lg text-xs">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">District</label>
                    <input type="text" id="edit-cust-district" name="district" placeholder="e.g. Colombo" class="w-full p-2 border border-gray-300 rounded-lg text-xs">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Province</label>
                    <input type="text" id="edit-cust-province" name="province" placeholder="e.g. Western" class="w-full p-2 border border-gray-300 rounded-lg text-xs">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Postal Code</label>
                    <input type="text" id="edit-cust-postal-code" name="postal_code" placeholder="e.g. 00300" class="w-full p-2 border border-gray-300 rounded-lg text-xs font-mono">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Gender</label>
                    <select id="edit-cust-gender" name="gender" class="w-full p-2 border border-gray-300 rounded-lg text-xs">
                        <option value="">Unspecified</option>
                        <option value="Female">Female</option>
                        <option value="Male">Male</option>
                        <option value="Non-Binary">Non-Binary</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Status</label>
                    <select id="edit-cust-status" name="status" class="w-full p-2 border border-gray-300 rounded-lg text-xs">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Special Notes & Sensitivities</label>
                <textarea id="edit-cust-notes" name="notes" rows="2" placeholder="Sensitivities, favorite refreshments..." class="w-full p-2 border border-gray-300 rounded-lg text-xs"></textarea>
            </div>
            <div class="pt-2 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="window.closeModal('edit-customer-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Update Profile</button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
    <script>
        function filterCustomers() {
            const query = document.getElementById('cust-search').value.toLowerCase().trim();
            const tier = document.getElementById('cust-tier-filter').value;

            document.querySelectorAll('.cust-row').forEach(row => {
                const name = row.getAttribute('data-name');
                const phone = row.getAttribute('data-phone');
                const email = row.getAttribute('data-email');
                const rowTier = row.getAttribute('data-tier');

                const matchQuery = !query || name.includes(query) || phone.includes(query) || email.includes(query);
                const matchTier = tier === 'all' || rowTier === tier;

                row.style.display = (matchQuery && matchTier) ? '' : 'none';
            });
        }

        function openEditCustomerModal(c) {
            document.getElementById('edit-customer-form').action = `/operations/customers/${c.id}`;
            document.getElementById('edit-cust-fname').value = c.first_name || '';
            document.getElementById('edit-cust-lname').value = c.last_name || '';
            document.getElementById('edit-cust-phone').value = c.phone || '';
            if (document.getElementById('edit-cust-alt-phone')) document.getElementById('edit-cust-alt-phone').value = c.alt_phone || '';
            document.getElementById('edit-cust-email').value = c.email || '';
            if (document.getElementById('edit-cust-address')) document.getElementById('edit-cust-address').value = c.address || '';
            if (document.getElementById('edit-cust-city')) document.getElementById('edit-cust-city').value = c.city || '';
            if (document.getElementById('edit-cust-district')) document.getElementById('edit-cust-district').value = c.district || '';
            if (document.getElementById('edit-cust-province')) document.getElementById('edit-cust-province').value = c.province || '';
            if (document.getElementById('edit-cust-postal-code')) document.getElementById('edit-cust-postal-code').value = c.postal_code || '';
            document.getElementById('edit-cust-gender').value = c.gender || '';
            document.getElementById('edit-cust-status').value = (c.status || 'Active').toLowerCase();
            document.getElementById('edit-cust-notes').value = c.notes || '';
            window.openModal('edit-customer-modal');
        }

        function openCustomerProfile(c) {
            document.getElementById('prof-avatar-letter').innerText = c.name.charAt(0);
            document.getElementById('prof-name').innerText = c.name;
            document.getElementById('prof-contact').innerText = `${c.email || 'No email'} • ${c.phone || 'No phone'}`;
            document.getElementById('prof-badge').innerText = c.membership;
            document.getElementById('prof-points').innerText = Number(c.loyalty_points || 0).toLocaleString();
            document.getElementById('prof-notes').innerText = c.notes || 'No special sensitivities recorded.';

            // Fetch real customer history from database
            fetch(`/pos/customers/${c.id}/history`)
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.customer) {
                        const cust = data.customer;
                        // Populate real appointments
                        const histEl = document.getElementById('prof-tab-history');
                        if (cust.recent_appointments && cust.recent_appointments.length > 0) {
                            histEl.innerHTML = cust.recent_appointments.map(a => `
                                <div class="p-3 bg-white border border-gray-200 rounded-lg flex items-center justify-between">
                                    <div>
                                        <p class="font-bold text-gray-900">${a.services_summary || 'Salon Appointment'}</p>
                                        <p class="text-[11px] text-gray-500">${a.formatted_date || a.date} with ${a.staff_name || 'Staff'}</p>
                                    </div>
                                    <span class="text-[11px] font-semibold px-2 py-0.5 rounded ${a.status === 'completed' ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-700'}">${a.status}</span>
                                </div>
                            `).join('');
                        } else {
                            histEl.innerHTML = '<div class="p-4 text-center text-gray-400 text-xs">No appointment history on file.</div>';
                        }

                        // Populate real sales/purchases
                        const purchEl = document.getElementById('prof-tab-purchases');
                        if (cust.recent_sales && cust.recent_sales.length > 0) {
                            purchEl.innerHTML = cust.recent_sales.map(s => `
                                <div class="p-3 bg-white border border-gray-200 rounded-lg flex justify-between items-center">
                                    <div>
                                        <p class="font-bold text-gray-900">${s.invoice_number}</p>
                                        <p class="text-[11px] text-gray-500">${s.date || 'Recent sale'} • ${s.items_count || 1} items</p>
                                    </div>
                                    <span class="font-mono font-bold text-gray-900">Rs. ${Number(s.total_amount || 0).toLocaleString('en-LK', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>
                                </div>
                            `).join('');
                        } else {
                            purchEl.innerHTML = '<div class="p-4 text-center text-gray-400 text-xs">No purchase transactions recorded yet.</div>';
                        }
                    }
                })
                .catch(err => {
                    console.log('History fetch notice:', err);
                });

            window.openModal('customer-profile-modal');
        }

        function setProfileTab(tab, btn) {
            document.querySelectorAll('.prof-tab-btn').forEach(b => {
                b.classList.remove('border-b-2', 'border-navy', 'text-navy');
                b.classList.add('text-gray-400');
            });
            btn.classList.add('border-b-2', 'border-navy', 'text-navy');
            btn.classList.remove('text-gray-400');

            document.getElementById('prof-tab-history').classList.add('hidden');
            document.getElementById('prof-tab-treatment').classList.add('hidden');
            document.getElementById('prof-tab-purchases').classList.add('hidden');

            document.getElementById(`prof-tab-${tab}`).classList.remove('hidden');
        }
    </script>
    @endpush
</x-layouts.app>
