<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Manage Service: {{ $service->name }}</x-slot>

    <!-- Breadcrumb & Back -->
    <div class="mb-4 flex items-center justify-between">
        <a href="{{ route('operations.services') }}" class="text-xs font-semibold text-gray-500 hover:text-navy flex items-center gap-1.5 transition-colors">
            <span>← Back to Services Menu</span>
        </a>
        <span class="text-xs font-mono px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200">
            ID: #{{ $service->id }} • {{ $service->category?->name ?? 'Service' }}
        </span>
    </div>

    <!-- Header Card -->
    <div class="salon-card p-5 mb-6 bg-white border border-gray-200 shadow-2xs">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-xl font-bold text-gray-900">{{ $service->name }}</h1>
                    <span class="text-xs px-2 py-0.5 rounded font-bold {{ $service->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">
                        {{ $service->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
                <p class="text-xs text-gray-500 mt-1 max-w-2xl">{{ $service->description ?: 'No detailed description configured.' }}</p>
            </div>

            <div class="flex items-center gap-3">
                <div class="text-right">
                    <span class="text-[10px] uppercase font-semibold text-gray-400 block">Default Base Price</span>
                    <span class="text-xl font-bold text-navy font-mono">{{ $currentTenant['currency'] }}{{ number_format($service->price, 2) }}</span>
                </div>
                <div class="text-right pl-3 border-l border-gray-200">
                    <span class="text-[10px] uppercase font-semibold text-gray-400 block">Standard Duration</span>
                    <span class="text-xl font-bold text-gray-800 font-mono">{{ $service->duration_minutes }}m</span>
                </div>
                <div class="pl-2">
                    <button type="button" onclick="window.openModal('edit-service-modal')" class="btn-secondary text-xs py-1.5 px-3">
                        Edit Service
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- ========================================== -->
        <!-- 1. SERVICE METHODS (Full Colour, Balayage) -->
        <!-- ========================================== -->
        <div class="salon-card p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                        <span>✨</span> Service Methods & Variations
                    </h3>
                    <p class="text-[11px] text-gray-400 mt-0.5">Define distinct execution techniques with their own starting prices</p>
                </div>
                <button type="button" onclick="window.openModal('add-method-modal')" class="btn-primary text-xs py-1.5 px-3">
                    + Add Method
                </button>
            </div>

            @if($service->methods->isEmpty())
                <div class="py-8 text-center text-gray-400 text-xs">
                    <p class="font-medium">No distinct methods configured.</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">When no methods are added, POS will use the service's base price ({{ $currentTenant['currency'] }}{{ number_format($service->price, 2) }}).</p>
                </div>
            @else
                <div class="divide-y divide-gray-100">
                    @foreach($service->methods as $m)
                        <div class="py-3 flex items-center justify-between gap-3 group">
                            <div>
                                <h4 class="text-xs font-bold text-gray-900">{{ $m->name }}</h4>
                                <div class="text-[11px] text-gray-500 flex items-center gap-2 mt-0.5">
                                    <span>⏱️ {{ $m->duration_minutes }} mins</span>
                                    @if($m->description)
                                        <span>•</span>
                                        <span class="line-clamp-1">{{ $m->description }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-xs font-bold text-gray-900 font-mono">
                                    {{ $currentTenant['currency'] }}{{ number_format($m->price, 2) }}
                                </span>
                                <form action="{{ route('operations.services.methods.delete', $m->id) }}" method="POST" onsubmit="return confirm('Remove method {{ $m->name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-gray-400 hover:text-rose-600 p-1 text-xs" title="Delete method">✕</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- ========================================== -->
        <!-- 2. OPTION GROUPS (Hair Length, Density)    -->
        <!-- ========================================== -->
        <div class="salon-card p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                        <span>⚙️</span> Service Option Groups (Hair Length, etc.)
                    </h3>
                    <p class="text-[11px] text-gray-400 mt-0.5">Client-specific options that adjust the configured service price</p>
                </div>
                <button type="button" onclick="window.openModal('add-group-modal')" class="btn-primary text-xs py-1.5 px-3">
                    + Add Group
                </button>
            </div>

            @if($service->optionGroups->isEmpty())
                <div class="py-8 text-center text-gray-400 text-xs">
                    <p class="font-medium">No option groups assigned.</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">Create groups like "Hair Length" or "Density" with price adjustments.</p>
                </div>
            @else
                <div class="space-y-4">
                    @foreach($service->optionGroups as $grp)
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200/80 space-y-2">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <h4 class="text-xs font-bold text-gray-900">{{ $grp->name }}</h4>
                                    @if($grp->is_required)
                                        <span class="text-[10px] bg-rose-50 text-rose-700 font-semibold px-1.5 rounded border border-rose-200">Required in POS</span>
                                    @else
                                        <span class="text-[10px] bg-gray-200 text-gray-700 px-1.5 rounded">Optional</span>
                                    @endif
                                </div>
                                <button type="button" onclick="openAddValueModal('{{ $grp->id }}', '{{ $grp->name }}')" class="text-[11px] text-navy font-bold hover:underline">
                                    + Add Value
                                </button>
                            </div>

                            <!-- Values Chips / List -->
                            <div class="flex items-center gap-2 flex-wrap pt-1">
                                @forelse($grp->values as $val)
                                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-gray-200 text-xs font-medium text-gray-800 shadow-2xs">
                                        <span>{{ $val->name }}</span>
                                        <span class="font-mono text-indigo-700 font-bold">
                                            {{ $val->price_adjustment >= 0 ? '+' : '-' }}{{ $currentTenant['currency'] }}{{ number_format(abs($val->price_adjustment), 2) }}
                                        </span>
                                        <form action="{{ route('operations.services.option-values.delete', $val->id) }}" method="POST" class="inline" onsubmit="return confirm('Remove value {{ $val->name }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-gray-400 hover:text-rose-600 font-bold ml-1 text-[10px]">✕</button>
                                        </form>
                                    </div>
                                @empty
                                    <span class="text-[11px] text-gray-400 italic">No values defined. Click "+ Add Value" to add options like Short, Medium, Long.</span>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>

    <!-- ========================================== -->
    <!-- 3. ELIGIBLE STAFF & STYLIST LEVEL PREMIUMS -->
    <!-- ========================================== -->
    <div class="salon-card p-5 mt-6 space-y-4">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
            <div>
                <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                    <span>✂️</span> Qualified Stylists & Pricing Hierarchy
                </h3>
                <p class="text-[11px] text-gray-400 mt-0.5">Active employees who can perform this service and their effective level or individual premiums</p>
            </div>
            <a href="{{ route('operations.stylist-levels') }}" class="btn-secondary text-xs">
                Manage Stylist Levels →
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
            @foreach($allStaff as $stf)
                @php
                    $level = $stf->stylistLevel;
                    $effPremium = $stf->individual_premium > 0 ? $stf->individual_premium : ($level?->default_premium ?? 0.00);
                @endphp
                <div class="p-3 bg-white rounded-xl border border-gray-200 flex items-center justify-between shadow-2xs">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center text-white font-bold text-xs" style="background-color: {{ $stf->color_code ?: '#161E54' }};">
                            {{ substr($stf->first_name, 0, 1) }}{{ substr($stf->last_name, 0, 1) }}
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-gray-900">{{ $stf->full_name }}</h4>
                            <span class="text-[10px] font-semibold text-indigo-700 bg-indigo-50 px-1.5 py-0.2 rounded border border-indigo-100">
                                {{ $level?->name ?? 'Standard' }}
                            </span>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="text-[10px] text-gray-400 block uppercase">Premium</span>
                        <span class="text-xs font-mono font-bold text-gray-900">
                            +{{ $currentTenant['currency'] }}{{ number_format($effPremium, 2) }}
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- ========================================== -->
    <!-- MODALS: ADD METHOD, ADD GROUP, ADD VALUE  -->
    <!-- ========================================== -->
    <!-- Add Method Modal -->
    <x-modal id="add-method-modal" title="Add Service Method" maxWidth="max-w-md" subtitle="Create specific variation (e.g. Balayage, Highlights)">
        <form action="{{ route('operations.services.methods.store', $service->id) }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Method Name *</label>
                <input type="text" name="name" required placeholder="e.g. Balayage" class="w-full p-2 border border-gray-300 rounded-lg text-xs">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Starting Price ({{ $currentTenant['currency'] }}) *</label>
                    <input type="number" step="0.01" name="price" required placeholder="100.00" class="w-full p-2 border border-gray-300 rounded-lg text-xs font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Duration (minutes) *</label>
                    <input type="number" name="duration_minutes" required value="90" min="5" class="w-full p-2 border border-gray-300 rounded-lg text-xs font-mono">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Short Description</label>
                <textarea name="description" rows="2" placeholder="Hand-painted dimensional highlights..." class="w-full p-2 border border-gray-300 rounded-lg text-xs"></textarea>
            </div>
            <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                <button type="button" onclick="window.closeModal('add-method-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Method</button>
            </div>
        </form>
    </x-modal>

    <!-- Add Option Group Modal -->
    <x-modal id="add-group-modal" title="Add Option Group" maxWidth="max-w-md" subtitle="e.g. Hair Length, Hair Density, Treatment Duration">
        <form action="{{ route('operations.services.option-groups.store', $service->id) }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Option Group Name *</label>
                <input type="text" name="name" required placeholder="e.g. Hair Length" class="w-full p-2 border border-gray-300 rounded-lg text-xs">
            </div>
            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" id="grp-required-check" name="is_required" value="1" class="rounded border-gray-300 text-navy focus:ring-navy">
                <label for="grp-required-check" class="text-xs text-gray-700">Require selection during POS checkout</label>
            </div>
            <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                <button type="button" onclick="window.closeModal('add-group-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Create Group</button>
            </div>
        </form>
    </x-modal>

    <!-- Add Option Value Modal -->
    <x-modal id="add-value-modal" title="Add Option Value" maxWidth="max-w-md" subtitle="Configure choice and price adjustment">
        <form id="add-value-form" method="POST" class="space-y-3 text-xs">
            @csrf
            <div class="p-2.5 bg-gray-50 rounded-lg border border-gray-200">
                <span class="text-[11px] text-gray-500">Group:</span> <strong id="modal-target-group-name" class="text-xs text-gray-900">Hair Length</strong>
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Value Label *</label>
                <input type="text" name="name" required placeholder="e.g. Long Hair" class="w-full p-2 border border-gray-300 rounded-lg text-xs">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Price Adjustment ({{ $currentTenant['currency'] }}) *</label>
                <input type="number" step="0.01" name="price_adjustment" required placeholder="25.00" class="w-full p-2 border border-gray-300 rounded-lg text-xs font-mono">
                <span class="text-[10px] text-gray-400 mt-0.5 block">Use 0 for base options (e.g. Short Hair +0), or positive value (e.g. 25.00)</span>
            </div>
            <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                <button type="button" onclick="window.closeModal('add-value-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Add Value</button>
            </div>
        </form>
    </x-modal>

    <!-- Edit Service Modal -->
    <x-modal id="edit-service-modal" title="Edit Service" maxWidth="max-w-md" subtitle="Update name, pricing, duration, and status">
        <form action="{{ route('operations.services.update', $service->id) }}" method="POST" class="space-y-3 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Service Name *</label>
                <input type="text" name="name" required value="{{ $service->name }}" class="w-full p-2 border border-gray-300 rounded-lg text-xs">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Base Price ({{ $currentTenant['currency'] }}) *</label>
                    <input type="number" step="0.01" name="price" required value="{{ $service->price }}" class="w-full p-2 border border-gray-300 rounded-lg text-xs font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Estimated Cost ({{ $currentTenant['currency'] }})</label>
                    <input type="number" step="0.01" name="cost" value="{{ $service->cost }}" class="w-full p-2 border border-gray-300 rounded-lg text-xs font-mono">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Standard Duration (minutes) *</label>
                <input type="number" name="duration_minutes" required value="{{ $service->duration_minutes }}" min="5" class="w-full p-2 border border-gray-300 rounded-lg text-xs font-mono">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Description</label>
                <textarea name="description" rows="2" class="w-full p-2 border border-gray-300 rounded-lg text-xs">{{ $service->description }}</textarea>
            </div>
            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" id="svc-active-check" name="is_active" value="1" {{ $service->is_active ? 'checked' : '' }} class="rounded border-gray-300 text-navy focus:ring-navy">
                <label for="svc-active-check" class="text-xs text-gray-700">Active (visible in booking and POS menu)</label>
            </div>
            <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                <button type="button" onclick="window.closeModal('edit-service-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Update Service</button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
    <script>
        function openAddValueModal(groupId, groupName) {
            document.getElementById('modal-target-group-name').innerText = groupName;
            document.getElementById('add-value-form').action = `/operations/services/option-groups/${groupId}/values`;
            window.openModal('add-value-modal');
        }
    </script>
    @endpush

</x-layouts.app>
