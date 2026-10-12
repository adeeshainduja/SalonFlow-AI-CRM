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
        @foreach($rooms as $r)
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
                    <button type="button" onclick="window.showToast('Schedule inspected for {{ $r['name'] }}', 'info')" class="btn-secondary text-[11px] px-2.5 py-1">
                        Timeline →
                    </button>
                    <button type="button" onclick="window.showToast('Status toggled', 'success')" class="text-navy font-semibold hover:underline">
                        Change Status
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Add Room Modal -->
    <x-modal id="add-room-modal" title="Add Facility Room / Suite" maxWidth="max-w-md" subtitle="Create room or add specialized equipment">
        <form onsubmit="event.preventDefault(); window.closeModal('add-room-modal'); window.showToast('Room added to facility!', 'success');" class="space-y-3">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Room / Resource Name</label>
                <input type="text" placeholder="e.g. VIP Oxygen Suite 2" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Room Category</label>
                <select class="w-full text-xs border border-gray-300 rounded-lg p-2">
                    <option>Private Treatment Suite</option>
                    <option>Styling & Color Zone</option>
                    <option>Facial & Skincare Suite</option>
                    <option>Massage & Body Care</option>
                    <option>Nail Lounge Throne</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Equipped Hardware / Machines</label>
                <input type="text" placeholder="e.g. Ultrasonic scrubber, LED canopy, Heated bed" class="w-full text-xs border border-gray-300 rounded-lg p-2">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('add-room-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Room</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
