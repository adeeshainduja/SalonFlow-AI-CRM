<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Automation Workflows Engine</x-slot>

    <x-page-header title="Smart Automation Workflows" subtitle="Automate client re-engagement, booking confirmations, birthday perks, and review generation triggers">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('create-workflow-modal')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Create Workflow
            </button>
        </x-slot>
    </x-page-header>

    <div class="space-y-4">
        @foreach($workflows as $wf)
            <div class="salon-card p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="space-y-2 flex-1">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        <h3 class="text-sm font-bold text-gray-900">{{ $wf['name'] }}</h3>
                        <x-status-badge :status="$wf['status']" />
                    </div>

                    <!-- Flow Diagram Pipeline -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-2 text-xs pt-1">
                        <div class="p-2.5 bg-gray-50 rounded-lg border border-gray-200">
                            <span class="text-[10px] uppercase font-bold text-gray-400 block mb-0.5">⚡ Trigger:</span>
                            <span class="text-gray-800 font-medium">{{ $wf['trigger'] }}</span>
                        </div>
                        <div class="p-2.5 bg-gray-50 rounded-lg border border-gray-200">
                            <span class="text-[10px] uppercase font-bold text-gray-400 block mb-0.5">🔍 Condition:</span>
                            <span class="text-gray-800 font-mono text-[11px]">{{ $wf['conditions'] ?? 'Standard criteria' }}</span>
                        </div>
                        <div class="p-2.5 bg-indigo-50/60 rounded-lg border border-indigo-200">
                            <span class="text-[10px] uppercase font-bold text-indigo-700 block mb-0.5">🚀 Action:</span>
                            <span class="text-indigo-950 font-medium">{{ $wf['actions'] ?? ($wf['action'] ?? 'Execute automated trigger') }}</span>
                        </div>
                    </div>
                </div>

                <div class="flex md:flex-col items-center md:items-end justify-between gap-2 shrink-0 border-t md:border-t-0 pt-3 md:pt-0">
                    <span class="text-[11px] font-mono text-gray-500 font-bold bg-gray-100 px-2 py-0.5 rounded">
                        {{ $wf['executions_count'] ?? ($wf['executed_count'] ?? 0) }} triggers fired
                    </span>
                    <button type="button" onclick="window.showToast('Workflow trigger rule updated.', 'info')" class="btn-secondary text-[11px] px-2.5 py-1">
                        Configure →
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Create Workflow Modal -->
    <x-modal id="create-workflow-modal" title="Create Smart Automation Workflow" maxWidth="max-w-lg" subtitle="Connect trigger events with automated messaging actions">
        <form onsubmit="event.preventDefault(); window.closeModal('create-workflow-modal'); window.showToast('New automation workflow activated!', 'success');" class="space-y-3">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Workflow Title</label>
                <input type="text" placeholder="e.g. 48h Color Aftercare Check-in SMS" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Trigger Event</label>
                <select class="w-full text-xs border border-gray-300 rounded-lg p-2">
                    <option>Appointment status changed to "Completed"</option>
                    <option>Appointment confirmed (24h prior)</option>
                    <option>Client birthday within 7 days</option>
                    <option>Client inactive for > 60 days</option>
                    <option>New client profile registered</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Execution Action</label>
                <select class="w-full text-xs border border-gray-300 rounded-lg p-2">
                    <option>Send Personalized SMS with Care Instructions</option>
                    <option>Send WhatsApp with Booking Voucher</option>
                    <option>Enqueue Outbound AI Voice Check-in Call</option>
                    <option>Add VIP Loyalty Bonus Points</option>
                </select>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('create-workflow-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Activate Workflow</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
