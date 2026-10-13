<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Walk-In & Salon Waitlist Queue</x-slot>

    <x-page-header title="Waitlist Queue Management" subtitle="Manage walk-in guests, desired services, preferred stylists, and chair seating dispatch">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('add-waitlist-modal')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Add to Waitlist
            </button>
        </x-slot>
    </x-page-header>

    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Guest Name</th>
                        <th class="px-5 py-3.5">Contact</th>
                        <th class="px-5 py-3.5">Desired Service</th>
                        <th class="px-5 py-3.5">Preferred Stylist</th>
                        <th class="px-5 py-3.5">Check-in Time</th>
                        <th class="px-5 py-3.5">Elapsed Wait</th>
                        <th class="px-5 py-3.5">Priority</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($waitlist as $w)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-gray-900">
                                {{ $w['customer'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-600">
                                {{ $w['phone'] ?: 'No phone' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-medium text-gray-900">
                                {{ $w['service'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-700">
                                {{ $w['preferred_staff'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500 text-[11px]">
                                {{ $w['added_time'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold font-mono text-amber-700">
                                {{ $w['wait_time'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $w['priority'] === 'VIP Diamond' ? 'bg-indigo-100 text-indigo-800' : 'bg-gray-100 text-gray-700' }}">
                                    {{ $w['priority'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$w['status']" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1">
                                <button type="button" onclick="seatGuest('{{ $w['customer'] }}', '{{ $w['service'] }}')"
                                        class="btn-primary text-[11px] px-2.5 py-1">
                                    Seat at Chair →
                                </button>
                                <button type="button" onclick="notifyGuest('{{ $w['customer'] }}', '{{ $w['phone'] }}')"
                                        class="btn-secondary text-[11px] px-2 py-1">
                                    SMS Alert
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-12 text-center text-gray-500">
                                <x-icon name="clock" class="w-8 h-8 text-gray-300 mx-auto mb-2" />
                                <p class="font-medium text-gray-700">No guests on the waitlist</p>
                                <p class="text-xs text-gray-400 mt-1">Walk-in clients added to the queue will appear here.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add to Waitlist Modal -->
    <x-modal id="add-waitlist-modal" title="Add Guest to Waitlist" maxWidth="max-w-md" subtitle="Enqueue walk-in client and trigger SMS notifications">
        <form action="{{ route('operations.waitlist.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Customer <span class="text-red-500">*</span></label>
                <select name="customer_id" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
                    <option value="">-- Select Customer --</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->first_name }} {{ $c->last_name }} ({{ $c->phone }})</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Desired Service <span class="text-red-500">*</span></label>
                    <select name="service_id" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
                        <option value="">-- Select Service --</option>
                        @foreach($services as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Preferred Specialist</label>
                    <select name="preferred_staff_id" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy">
                        <option value="">Any Available Specialist</option>
                        @foreach($staff as $st)
                            <option value="{{ $st->id }}">{{ $st->first_name }} {{ $st->last_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Notes</label>
                <textarea name="notes" rows="2" placeholder="Walk-in notes, preferences..." class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy"></textarea>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('add-waitlist-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Add to Queue</button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
    <script>
        function seatGuest(cust, svc) {
            window.showToast(`Guest ${cust} seated for ${svc}! Shifted to in-service.`, 'success');
        }
        function notifyGuest(cust, phone) {
            window.showToast(`Automated SMS sent to ${cust} (${phone}): "Your station is now ready!"`, 'info');
        }
    </script>
    @endpush
</x-layouts.app>
