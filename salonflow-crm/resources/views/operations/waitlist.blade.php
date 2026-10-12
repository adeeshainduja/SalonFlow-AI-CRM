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
                    @foreach($waitlist as $w)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-gray-900">
                                {{ $w['customer'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-600">
                                {{ $w['phone'] }}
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
                                <button type="button" onclick="seatGuestDemo('{{ $w['customer'] }}', '{{ $w['service'] }}')"
                                        class="btn-primary text-[11px] px-2.5 py-1">
                                    Seat at Chair →
                                </button>
                                <button type="button" onclick="notifyGuestDemo('{{ $w['customer'] }}', '{{ $w['phone'] }}')"
                                        class="btn-secondary text-[11px] px-2 py-1">
                                    SMS Alert
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add to Waitlist Modal -->
    <x-modal id="add-waitlist-modal" title="Add Guest to Waitlist" maxWidth="max-w-md" subtitle="Enqueue walk-in client and trigger SMS notifications">
        <form onsubmit="event.preventDefault(); window.closeModal('add-waitlist-modal'); window.showToast('Guest added to live waitlist!', 'success');" class="space-y-3">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Customer Name</label>
                <input type="text" placeholder="e.g. Claire Underwood" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Phone Number for SMS alert</label>
                <input type="tel" placeholder="+1 (555) 000-0000" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Desired Service</label>
                    <select class="w-full text-xs border border-gray-300 rounded-lg p-2">
                        <option>Precision Cut & Style</option>
                        <option>Hydra-Radiance Facial</option>
                        <option>Deluxe Gel Manicure</option>
                        <option>Signature Balayage</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Preferred Specialist</label>
                    <select class="w-full text-xs border border-gray-300 rounded-lg p-2">
                        <option>Any Available Stylist</option>
                        <option>Elena Rostova</option>
                        <option>Marcus Vance</option>
                        <option>Chloe Bennett</option>
                        <option>Liam Chen</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Priority</label>
                <select class="w-full text-xs border border-gray-300 rounded-lg p-2">
                    <option>Normal Walk-in</option>
                    <option>VIP Member Priority</option>
                    <option>Emergency Service Fix</option>
                </select>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('add-waitlist-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Add to Queue</button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
    <script>
        function seatGuestDemo(cust, svc) {
            window.showToast(`Guest ${cust} seated for ${svc}! Shifted to in-service.`, 'success');
        }
        function notifyGuestDemo(cust, phone) {
            window.showToast(`Automated SMS sent to ${cust} (${phone}): "Your station is now ready!"`, 'info');
        }
    </script>
    @endpush
</x-layouts.app>
