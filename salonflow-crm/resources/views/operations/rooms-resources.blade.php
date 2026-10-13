<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Rooms & Equipment Resources</x-slot>

    <x-page-header title="Treatment Rooms & Equipment" subtitle="Facility station management, dedicated suites, and shared high-tech medical spa equipment">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('add-room-modal')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Add Suite / Resource
            </button>
        </x-slot>
    </x-page-header>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($rooms as $r)
            <div class="salon-card p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <div>
                            <h3 class="text-sm font-bold text-gray-900">{{ $r['name'] }}</h3>
                            <span class="text-[11px] text-gray-500">{{ $r['type'] }} • Capacity: {{ $r['capacity'] }} client(s)</span>
                        </div>
                        <x-status-badge :status="$r['status']" />
                    </div>

                    <div class="my-3 p-3 bg-gray-50 rounded-lg border border-gray-100 text-xs space-y-1.5">
                        <div>
                            <span class="text-gray-400 block text-[10px] uppercase font-semibold">Allocated Equipment:</span>
                            <span class="text-gray-800 font-medium">{{ $r['equipment'] }}</span>
                        </div>
                        <div class="pt-1 border-t border-gray-200">
                            <span class="text-gray-400 block text-[10px] uppercase font-semibold">Active Booking:</span>
                            <span class="text-indigo-900 font-bold font-mono">{{ $r['current_booking'] }}</span>
                        </div>
                    </div>
                </div>

                <div class="pt-2 border-t border-gray-100 flex items-center justify-between text-xs">
                    <span class="text-[11px] text-gray-500">Suite Ready</span>
                    <span class="text-navy font-semibold text-xs">Station #{{ $r['id'] }}</span>
                </div>
            </div>
        @empty
            <div class="col-span-full py-16 text-center salon-card">
                <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-navy">
                    <x-icon name="sparkles" class="w-8 h-8" />
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">No treatment suites created yet</h3>
                <p class="text-xs text-gray-500 max-w-sm mx-auto mb-5">
                    Define styling stations, private facial suites, and spa massage rooms for your branch.
                </p>
                <button type="button" onclick="window.openModal('add-room-modal')" class="btn-primary text-xs inline-flex items-center gap-1.5">
                    <x-icon name="plus" class="w-3.5 h-3.5" /> Add First Suite
                </button>
            </div>
        @endforelse
    </div>

    <!-- Add Room Modal -->
    <x-modal id="add-room-modal" title="Add Facility Room / Suite" maxWidth="max-w-md" subtitle="Create room or add specialized equipment">
        <form action="{{ route('operations.rooms.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Room / Resource Name <span class="text-red-500">*</span></label>
                <input type="text" name="name" placeholder="e.g. VIP Facial Suite 1" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Capacity (Clients)</label>
                <input type="number" name="capacity" min="1" value="1" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Equipment & Amenities</label>
                <textarea name="description" rows="2" placeholder="e.g. Ergonomic hydraulic bed, hot towel cabi, LED canopy" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy"></textarea>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('add-room-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Room</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
