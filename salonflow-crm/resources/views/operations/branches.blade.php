<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Branches Directory</x-slot>

    <x-page-header title="Branch Locations" subtitle="Multi-location salon infrastructure, working hours, and facility capacity">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('add-branch-modal')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Add Location
            </button>
        </x-slot>
    </x-page-header>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($branches as $b)
            <div class="salon-card p-5 flex flex-col justify-between {{ ($currentBranch && $b['id'] == $currentBranch['id']) ? 'border-2 border-navy ring-2 ring-navy/5' : '' }}">
                <div>
                    <!-- Header -->
                    <div class="flex items-start justify-between gap-2 mb-3">
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h3 class="font-bold text-sm text-gray-900">{{ $b['name'] }}</h3>
                                @if($b['is_main'])
                                    <span class="text-[10px] bg-navy text-white px-1.5 py-0.2 rounded font-bold">Main Flagship</span>
                                @endif
                            </div>
                            <span class="text-[11px] font-mono text-gray-400">{{ $b['code'] }}</span>
                        </div>
                        <x-status-badge :status="$b['status']" />
                    </div>

                    <!-- Details -->
                    <div class="space-y-2 text-xs text-gray-600 py-3 border-t border-b border-gray-100">
                        <div class="flex items-start gap-2">
                            <x-icon name="branches" class="w-4 h-4 text-gray-400 shrink-0 mt-0.5" />
                            <span>{{ $b['address'] ?: 'No address specified' }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-icon name="phone" class="w-4 h-4 text-gray-400 shrink-0" />
                            <span>{{ $b['phone'] ?: 'No phone' }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-icon name="calendar" class="w-4 h-4 text-gray-400 shrink-0" />
                            <span>{{ $b['hours'] }}</span>
                        </div>
                    </div>

                    <!-- Metrics -->
                    <div class="grid grid-cols-2 gap-2 my-3 text-center text-xs">
                        <div class="p-2 bg-gray-50 rounded border border-gray-100">
                            <span class="text-[10px] text-gray-400 block">Assigned Staff</span>
                            <span class="font-bold text-gray-900 font-mono">{{ $b['staff_count'] }} Employees</span>
                        </div>
                        <div class="p-2 bg-gray-50 rounded border border-gray-100">
                            <span class="text-[10px] text-gray-400 block">Styling Chairs</span>
                            <span class="font-bold text-gray-900 font-mono">{{ $b['chairs'] }} Stations</span>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="pt-3 border-t border-gray-100 flex items-center justify-between">
                    @if($currentBranch && $b['id'] == $currentBranch['id'])
                        <span class="text-[11px] font-bold text-emerald-700 flex items-center gap-1">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Currently Active
                        </span>
                    @else
                        <span class="text-[11px] text-gray-500 font-medium">Branch Location</span>
                    @endif
                    <span class="text-xs text-navy font-semibold">Active Studio</span>
                </div>
            </div>
        @empty
            <div class="col-span-full py-16 text-center salon-card">
                <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-navy">
                    <x-icon name="branches" class="w-8 h-8" />
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">No branches created yet</h3>
                <p class="text-xs text-gray-500 max-w-sm mx-auto mb-5">
                    Start by setting up your first salon branch or flagship studio location.
                </p>
                <button type="button" onclick="window.openModal('add-branch-modal')" class="btn-primary text-xs inline-flex items-center gap-1.5">
                    <x-icon name="plus" class="w-3.5 h-3.5" /> Create First Branch
                </button>
            </div>
        @endforelse
    </div>

    <!-- Add Branch Modal -->
    <x-modal id="add-branch-modal" title="Add Salon Location" maxWidth="max-w-md" subtitle="Expand to new branch or boutique studio">
        <form action="{{ route('operations.branches.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Branch Name <span class="text-red-500">*</span></label>
                <input type="text" name="name" placeholder="e.g. Downtown Flagship Studio" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Street Address</label>
                <input type="text" name="address" placeholder="Full street address and suite" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Phone Number</label>
                    <input type="tel" name="phone" placeholder="+1 (555) 000-0000" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Branch Email</label>
                    <input type="email" name="email" placeholder="branch@salon.com" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy">
                </div>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('add-branch-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Branch</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
