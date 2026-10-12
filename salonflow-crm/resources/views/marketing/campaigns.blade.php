<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Marketing Campaigns</x-slot>

    <x-page-header title="Marketing Campaigns & Messaging Blasts" subtitle="Targeted SMS blasts, WhatsApp announcements, and AI-driven client reactivation">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('create-campaign-modal')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Launch Campaign
            </button>
        </x-slot>
    </x-page-header>

    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Campaign Name</th>
                        <th class="px-5 py-3.5">Channel</th>
                        <th class="px-5 py-3.5">Audience Size</th>
                        <th class="px-5 py-3.5">Delivery Rate</th>
                        <th class="px-5 py-3.5">Click-Through</th>
                        <th class="px-5 py-3.5">Bookings Generated</th>
                        <th class="px-5 py-3.5">Attributed Revenue</th>
                        <th class="px-5 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @foreach($campaigns as $camp)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 font-bold text-gray-900">
                                {{ $camp['name'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="bg-indigo-50 text-indigo-700 font-semibold px-2 py-0.5 rounded border border-indigo-200 text-[11px]">
                                    {{ $camp['channel'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-700">
                                {{ $camp['recipients'] }} clients
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-emerald-700 font-bold">
                                {{ $camp['delivered'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-indigo-700 font-bold">
                                {{ $camp['clicks'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-gray-900">
                                {{ $camp['bookings_attributed'] }} bookings
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-emerald-700 text-sm">
                                {{ $camp['revenue_generated'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$camp['status']" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create Campaign Modal -->
    <x-modal id="create-campaign-modal" title="Launch Client Campaign" maxWidth="max-w-md" subtitle="Segment audience and broadcast promotion">
        <form onsubmit="event.preventDefault(); window.closeModal('create-campaign-modal'); window.showToast('Campaign scheduled & queued for broadcast!', 'success');" class="space-y-3">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Campaign Name</label>
                <input type="text" placeholder="e.g. Weekend Balayage Flash Sale" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Audience Segment</label>
                <select class="w-full text-xs border border-gray-300 rounded-lg p-2">
                    <option>All Clients with Active Phone Numbers (640)</option>
                    <option>VIP Diamond & Platinum Tier (82)</option>
                    <option>Clients Inactive for > 45 Days (118)</option>
                    <option>Clients who booked Facials previously (164)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Broadcast Channel</label>
                <select class="w-full text-xs border border-gray-300 rounded-lg p-2">
                    <option>SMS Text Message</option>
                    <option>WhatsApp Direct Business</option>
                    <option>Email Newsletter</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Message Copy</label>
                <textarea rows="3" class="w-full text-xs border border-gray-300 rounded-lg p-2" placeholder="Hi {first_name}, treat yourself this weekend with 20% off..."></textarea>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('create-campaign-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Dispatch Campaign</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
