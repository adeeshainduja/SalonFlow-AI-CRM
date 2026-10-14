<x-layouts.app :currentTenant="$currentTenant">
    <x-slot name="title">Payment Methods Configuration</x-slot>

    <x-page-header title="Payment Methods" subtitle="Configure accepted payment tender types, POS permissions, and linked finance accounts for {{ $currentTenant['name'] }}">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('modal-add-payment-method')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Add Payment Method
            </button>
        </x-slot>
    </x-page-header>

    @if(session('success'))
        <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-lg flex items-center justify-between">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800">✕</button>
        </div>
    @endif

    <div class="salon-card overflow-hidden">
        <table class="w-full text-left text-xs">
            <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                <tr>
                    <th class="px-5 py-3.5">Method Name</th>
                    <th class="px-5 py-3.5">System Code</th>
                    <th class="px-5 py-3.5">Default Ledger Account</th>
                    <th class="px-5 py-3.5 text-center">Allowed in POS</th>
                    <th class="px-5 py-3.5 text-center">Requires Ref #</th>
                    <th class="px-5 py-3.5 text-center">Status</th>
                    <th class="px-5 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-gray-700">
                @foreach($methods as $pm)
                    <tr class="hover:bg-gray-50/75 transition-colors">
                        <td class="px-5 py-3.5 font-bold text-gray-900">
                            {{ $pm->name }}
                        </td>
                        <td class="px-5 py-3.5 font-mono text-gray-500 text-[11px]">
                            {{ $pm->code }}
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            @if($pm->defaultAccount)
                                <span class="bg-gray-100 text-gray-700 px-2 py-0.5 rounded text-[11px] border border-gray-200">
                                    {{ $pm->defaultAccount->name }} ({{ $pm->defaultAccount->code }})
                                </span>
                            @else
                                <span class="text-gray-400 text-[10px]">Auto-route</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-center">
                            @if($pm->allowed_in_pos)
                                <span class="text-emerald-600 font-bold">✓ Active</span>
                            @else
                                <span class="text-gray-400">Back-office only</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-center">
                            @if($pm->requires_reference)
                                <span class="text-amber-700 font-medium">Required</span>
                            @else
                                <span class="text-gray-400">Optional</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-center">
                            @if($pm->is_active)
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-300">
                                    Active
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-gray-100 text-gray-600 border border-gray-300">
                                    Inactive
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            @if(!$pm->is_system)
                                <form method="POST" action="{{ route('finance.payment-methods.toggle', $pm->id) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-navy hover:underline text-[11px] font-semibold">
                                        {{ $pm->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            @else
                                <span class="text-gray-400 text-[10px] italic">System Default</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Modal Add Payment Method -->
    <x-modal id="modal-add-payment-method" title="New Payment Method" maxWidth="max-w-md" subtitle="Configure additional payment tender method">
        <form method="POST" action="{{ route('finance.payment-methods.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Method Name *</label>
                <input type="text" name="name" required placeholder="e.g. Koko Pay, Mintpay, Amex" class="input-field text-xs w-full">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Method Code *</label>
                <input type="text" name="code" required placeholder="e.g. KOKO, MINTPAY" class="input-field text-xs w-full font-mono uppercase">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Default Ledger Account</label>
                <select name="default_account_id" class="input-field text-xs w-full">
                    <option value="">Auto-detect Account</option>
                    @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}">{{ $acc->name }} ({{ $acc->code }})</option>
                    @endforeach
                </select>
            </div>
            <div class="space-y-2 pt-1">
                <label class="flex items-center gap-2 cursor-pointer text-xs text-gray-700">
                    <input type="checkbox" name="allowed_in_pos" value="1" checked class="rounded border-gray-300 text-navy">
                    <span>Allow as customer tender method in POS</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-xs text-gray-700">
                    <input type="checkbox" name="requires_reference" value="1" class="rounded border-gray-300 text-navy">
                    <span>Mandatory transaction reference / slip number</span>
                </label>
            </div>
            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="window.closeModal('modal-add-payment-method')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Payment Method</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
