<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Unified AI Conversations Inbox</x-slot>

    <x-page-header title="Unified Conversations & Communications Inbox" subtitle="All voice calls, web chats, WhatsApp, and SMS inquiries aggregated into a single omni-channel console">
        <x-slot name="actions">
            <button type="button" onclick="window.showToast('All inbox streams updated in real time!', 'success')" class="btn-primary text-xs">
                Sync All Channels
            </button>
        </x-slot>
    </x-page-header>

    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Channel</th>
                        <th class="px-5 py-3.5">Contact / Customer</th>
                        <th class="px-5 py-3.5">Timestamp</th>
                        <th class="px-5 py-3.5">Intent / Inquiry</th>
                        <th class="px-5 py-3.5">Duration</th>
                        <th class="px-5 py-3.5">Sentiment</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($conversations as $conv)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-medium bg-gray-100 text-gray-800 border border-gray-200">
                                    <x-icon :name="$conv['icon'] ?? 'chat'" class="w-3.5 h-3.5" />
                                    {{ $conv['channel'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-gray-900">
                                {{ $conv['customer_name'] ?? ($conv['caller'] ?? 'Client') }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500 text-[11px]">
                                {{ $conv['created_at'] ?? ($conv['time'] ?? 'Recent') }}
                            </td>
                            <td class="px-5 py-3.5 text-gray-700 max-w-xs font-medium">
                                {{ $conv['intent'] ?? 'Inquiry' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-600">
                                {{ $conv['duration_seconds'] ? $conv['duration_seconds'] . 's' : ($conv['duration'] ?? '0s') }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-emerald-700 font-bold">
                                {{ $conv['sentiment'] ?? 'Neutral' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$conv['status']" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1">
                                <button type="button" onclick="window.showToast('Conversation thread opened.', 'info')" class="btn-secondary text-[11px] px-2.5 py-1">
                                    Open Thread →
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center text-gray-500">
                                <x-icon name="sparkles" class="w-8 h-8 text-gray-300 mx-auto mb-2" />
                                <p class="font-medium text-gray-700">No AI conversations logged</p>
                                <p class="text-xs text-gray-400 mt-1">Inbound voice telephony and web chat transcripts will appear here.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
