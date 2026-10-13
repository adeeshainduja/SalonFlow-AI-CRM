<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">System Activity & Audit Log</x-slot>

    <x-page-header title="Activity Log & Audit Trail" subtitle="Immutable security log of financial transactions, appointment creation, logins, and settings changes">
        <x-slot name="actions">
            <button type="button" onclick="window.exportTableToCSV('audit-log-table', 'audit-log.csv')" class="btn-secondary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export Audit CSV
            </button>
        </x-slot>
    </x-page-header>

    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table id="audit-log-table" class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Timestamp</th>
                        <th class="px-5 py-3.5">User / Actor</th>
                        <th class="px-5 py-3.5">Action Executed</th>
                        <th class="px-5 py-3.5">Affected Target Entity</th>
                        <th class="px-5 py-3.5">IP Address / Client</th>
                        <th class="px-5 py-3.5 text-right">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($logs as $l)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500 text-[11px]">
                                {{ $l['date'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-gray-900">
                                {{ $l['user'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="bg-indigo-50 text-indigo-700 font-semibold px-2 py-0.5 rounded border border-indigo-200 text-[11px]">
                                    {{ $l['action'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-gray-700 font-mono text-[11px]">
                                {{ $l['entity'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500 text-[11px]">
                                {{ $l['ip'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <button type="button" onclick="window.showToast('Activity event inspected.', 'info')" class="text-navy font-semibold hover:underline text-[11px]">
                                    Inspect →
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-gray-500">
                                <x-icon name="shield" class="w-8 h-8 text-gray-300 mx-auto mb-2" />
                                <p class="font-medium text-gray-700">No activity log entries yet</p>
                                <p class="text-xs text-gray-400 mt-1">Audit log events will be captured automatically when platform actions occur.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
