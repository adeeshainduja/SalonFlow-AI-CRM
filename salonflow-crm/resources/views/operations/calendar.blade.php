<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Appointment Calendar</x-slot>

    <!-- Header & Controls -->
    <x-page-header title="Appointment Calendar" subtitle="Interactive schedule by time, station, and stylist">
        <x-slot name="actions">
            <!-- View Mode Switcher -->
            <div class="inline-flex items-center p-1 rounded-lg bg-white border border-gray-200 text-xs shadow-2xs">
                <button type="button" onclick="setCalendarView('day', this)" class="cal-view-btn px-3 py-1 rounded-md font-semibold text-gray-900 bg-gray-100">Day View</button>
                <button type="button" onclick="setCalendarView('week', this)" class="cal-view-btn px-3 py-1 rounded-md text-gray-500 hover:text-gray-900">Week View</button>
                <button type="button" onclick="setCalendarView('month', this)" class="cal-view-btn px-3 py-1 rounded-md text-gray-500 hover:text-gray-900">Month View</button>
                <button type="button" onclick="setCalendarView('staff', this)" class="cal-view-btn px-3 py-1 rounded-md text-gray-500 hover:text-gray-900">Staff Columns</button>
            </div>

            <!-- Date Navigator -->
            <div class="flex items-center gap-1 bg-white border border-gray-200 rounded-lg p-1 text-xs shadow-2xs">
                <button type="button" onclick="shiftDate(-1)" class="p-1 hover:bg-gray-100 rounded text-gray-600">◀</button>
                <span id="cal-current-date-label" class="px-2 font-bold text-gray-800">{{ now()->format('l, M d, Y') }}</span>
                <button type="button" onclick="shiftDate(1)" class="p-1 hover:bg-gray-100 rounded text-gray-600">▶</button>
                <button type="button" onclick="goToToday()" class="ml-1 text-[11px] bg-gray-50 hover:bg-gray-100 border border-gray-200 px-2 py-0.5 rounded font-medium">Today</button>
            </div>

            <!-- Staff Filter -->
            <select id="cal-staff-filter" onchange="filterCalendarByStaff(this.value)" class="text-xs bg-white border border-gray-200 rounded-lg p-2 shadow-2xs font-medium">
                <option value="all">All Stylists ({{ count($staff) }})</option>
                @foreach($staff as $s)
                    <option value="{{ $s['name'] }}">{{ $s['name'] }} ({{ $s['category'] }})</option>
                @endforeach
            </select>

            <button type="button" onclick="window.openModal('quick-modal-appointment')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> New Booking
            </button>
        </x-slot>
    </x-page-header>

    <!-- Conflict Warning Banner (Demo) -->
    <div id="conflict-warning-banner" class="hidden mb-4 p-3 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900 flex items-center justify-between">
        <div class="flex items-center gap-2">
            <x-icon name="alert-triangle" class="w-4 h-4 text-amber-600 shrink-0" />
            <span><strong>Potential Double-Booking Warning:</strong> VIP Spa Suite is requested by 2 clients at 01:00 PM.</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-amber-700 font-semibold hover:underline text-[11px]">Dismiss</button>
    </div>

    <!-- Calendar Grid Body -->
    <div class="salon-card overflow-hidden">
        <!-- Staff Column Headers -->
        <div id="cal-staff-headers" class="grid grid-cols-6 border-b border-gray-200 bg-gray-50/75 text-xs text-center font-bold text-gray-700 divide-x divide-gray-200">
            <div class="py-3 px-2 text-gray-400 font-mono text-[11px] uppercase">Time Slot</div>
            @foreach(array_slice($staff, 0, 5) as $s)
                <div class="py-2.5 px-2 flex flex-col items-center gap-1">
                    <span class="truncate text-gray-900">{{ $s['name'] }}</span>
                    <span class="text-[10px] font-normal text-gray-500">{{ $s['role'] }}</span>
                </div>
            @endforeach
        </div>

        <!-- Hourly Timeline Rows -->
        <div class="divide-y divide-gray-100 text-xs">
            @php
                $hours = ['09:00 AM', '10:00 AM', '11:00 AM', '12:00 PM', '01:00 PM', '02:00 PM', '03:00 PM', '04:00 PM', '05:00 PM', '06:00 PM'];
            @endphp

            @foreach($hours as $hour)
                <div class="grid grid-cols-6 divide-x divide-gray-100 min-h-[72px] hover:bg-gray-50/30 transition-colors">
                    <!-- Time Label Column -->
                    <div class="p-2 text-right pr-3 font-mono text-[11px] text-gray-400 select-none bg-gray-50/30">
                        {{ $hour }}
                    </div>

                    <!-- Column 1: Elena Rostova -->
                    <div class="p-1.5 relative">
                        @if($hour === '09:00 AM')
                            <div class="p-2 rounded-lg bg-blue-50 border border-blue-200 text-[11px] shadow-2xs cursor-pointer hover:bg-blue-100 transition-colors"
                                 onclick="openAppointmentDetails('APT-2026-107', 'Olivia Martinez', 'Precision Cut & Style', 'Elena Rostova', '$95.00', 'Completed')">
                                <div class="font-bold text-blue-950">Olivia Martinez</div>
                                <div class="text-blue-700 text-[10px]">Cut & Style ($95)</div>
                                <span class="inline-block mt-0.5 text-[9px] bg-blue-200 text-blue-800 px-1 py-0.2 rounded font-semibold">Completed</span>
                            </div>
                        @elseif($hour === '02:00 PM')
                            <div class="p-2 rounded-lg bg-indigo-50 border border-indigo-200 text-[11px] shadow-2xs cursor-pointer hover:bg-indigo-100 transition-colors"
                                 onclick="openAppointmentDetails('APT-2026-104', 'Michael Torres', 'Precision Designer Cut & Style', 'Elena Rostova', '$95.00', 'Confirmed')">
                                <div class="font-bold text-indigo-950">Michael Torres</div>
                                <div class="text-indigo-700 text-[10px]">Precision Cut & Style ($95)</div>
                                <span class="inline-block mt-0.5 text-[9px] bg-emerald-100 text-emerald-800 px-1 py-0.2 rounded font-semibold">Confirmed</span>
                            </div>
                        @endif
                    </div>

                    <!-- Column 2: Marcus Vance -->
                    <div class="p-1.5 relative">
                        @if($hour === '10:00 AM')
                            <div class="p-2 rounded-lg bg-amber-50 border border-amber-200 text-[11px] shadow-2xs cursor-pointer hover:bg-amber-100 transition-colors row-span-2"
                                 onclick="openAppointmentDetails('APT-2026-101', 'Sarah Jenkins', 'Signature Balayage & Gloss', 'Marcus Vance', '$245.00', 'In Progress')">
                                <div class="font-bold text-amber-950">Sarah Jenkins (VIP)</div>
                                <div class="text-amber-800 text-[10px]">Signature Balayage ($245)</div>
                                <div class="text-[10px] text-amber-600 mt-0.5">Color Suite 2 • 150m</div>
                                <span class="inline-block mt-1 text-[9px] bg-amber-200 text-amber-900 px-1 py-0.2 rounded font-semibold">In Progress</span>
                            </div>
                        @endif
                    </div>

                    <!-- Column 3: Chloe Bennett -->
                    <div class="p-1.5 relative">
                        @if($hour === '11:00 AM')
                            <div class="p-2 rounded-lg bg-cyan-50 border border-cyan-200 text-[11px] shadow-2xs cursor-pointer hover:bg-cyan-100 transition-colors"
                                 onclick="openAppointmentDetails('APT-2026-102', 'Amanda Brooks', 'Hydra-Radiance Oxygen Facial', 'Chloe Bennett', '$165.00', 'Checked In')">
                                <div class="font-bold text-cyan-950">Amanda Brooks</div>
                                <div class="text-cyan-800 text-[10px]">Hydra Facial ($165)</div>
                                <span class="inline-block mt-0.5 text-[9px] bg-cyan-200 text-cyan-800 px-1 py-0.2 rounded font-semibold">Checked In</span>
                            </div>
                        @elseif($hour === '01:00 PM')
                            <div class="p-2 rounded-lg bg-purple-50 border border-purple-200 text-[11px] shadow-2xs cursor-pointer hover:bg-purple-100 transition-colors"
                                 onclick="openAppointmentDetails('APT-2026-103', 'Emily Zhang', '24K Gold Cellular Anti-Aging Facial', 'Chloe Bennett', '$220.00', 'Confirmed')">
                                <div class="font-bold text-purple-950">Emily Zhang (VIP)</div>
                                <div class="text-purple-800 text-[10px]">24K Gold Facial ($220)</div>
                                <span class="inline-block mt-0.5 text-[9px] bg-emerald-100 text-emerald-800 px-1 py-0.2 rounded font-semibold">Confirmed</span>
                            </div>
                        @endif
                    </div>

                    <!-- Column 4: Liam Chen -->
                    <div class="p-1.5 relative">
                        @if($hour === '11:00 AM')
                            <div class="p-2 rounded-lg bg-emerald-50 border border-emerald-200 text-[11px] shadow-2xs cursor-pointer hover:bg-emerald-100 transition-colors"
                                 onclick="openAppointmentDetails('APT-2026-109', 'Rachel Green', 'Royal Spa Pedicure', 'Liam Chen', '$85.00', 'Completed')">
                                <div class="font-bold text-emerald-950">Rachel Green</div>
                                <div class="text-emerald-800 text-[10px]">Spa Pedicure ($85)</div>
                                <span class="inline-block mt-0.5 text-[9px] bg-emerald-200 text-emerald-800 px-1 py-0.2 rounded font-semibold">Completed</span>
                            </div>
                        @elseif($hour === '03:00 PM')
                            <div class="p-2 rounded-lg bg-indigo-50 border border-indigo-200 text-[11px] shadow-2xs cursor-pointer hover:bg-indigo-100 transition-colors"
                                 onclick="openAppointmentDetails('APT-2026-105', 'Jessica Taylor', 'Deluxe Gel Couture Manicure', 'Liam Chen', '$65.00', 'Confirmed')">
                                <div class="font-bold text-indigo-950">Jessica Taylor</div>
                                <div class="text-indigo-800 text-[10px]">Gel Manicure ($65)</div>
                                <span class="inline-block mt-0.5 text-[9px] bg-emerald-100 text-emerald-800 px-1 py-0.2 rounded font-semibold">Confirmed</span>
                            </div>
                        @elseif($hour === '04:00 PM')
                            <div class="p-2 rounded-lg bg-indigo-50 border border-indigo-200 text-[11px] shadow-2xs cursor-pointer hover:bg-indigo-100 transition-colors"
                                 onclick="openAppointmentDetails('APT-2026-106', 'David Reynolds', 'Swedish Aromatherapy Body Massage', 'Liam Chen', '$140.00', 'Confirmed')">
                                <div class="font-bold text-indigo-950">David Reynolds</div>
                                <div class="text-indigo-800 text-[10px]">Swedish Massage ($140)</div>
                                <span class="inline-block mt-0.5 text-[9px] bg-emerald-100 text-emerald-800 px-1 py-0.2 rounded font-semibold">Confirmed</span>
                            </div>
                        @endif
                    </div>

                    <!-- Column 5: Sophia Rossi -->
                    <div class="p-1.5 relative">
                        <div class="h-full border border-dashed border-gray-200 rounded flex items-center justify-center text-[10px] text-gray-300 hover:border-gray-400 hover:text-navy cursor-pointer"
                             onclick="window.openModal('quick-modal-appointment')">
                            + Available
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Appointment Inspector Drawer / Modal -->
    <x-modal id="appointment-detail-modal" title="Appointment Details" maxWidth="max-w-md" subtitle="Manage scheduled client booking">
        <div class="space-y-3 text-xs">
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-200 space-y-1.5">
                <div class="flex justify-between"><span class="text-gray-500">Booking Code:</span> <strong id="apt-modal-code" class="font-mono text-gray-900">APT-2026-101</strong></div>
                <div class="flex justify-between"><span class="text-gray-500">Customer:</span> <strong id="apt-modal-customer" class="text-gray-900">Sarah Jenkins</strong></div>
                <div class="flex justify-between"><span class="text-gray-500">Service:</span> <span id="apt-modal-service" class="font-medium text-gray-900">Signature Balayage & Gloss</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Assigned Stylist:</span> <span id="apt-modal-staff" class="font-medium text-gray-900">Marcus Vance</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Estimated Total:</span> <strong id="apt-modal-price" class="font-mono text-gray-900">$245.00</strong></div>
                <div class="flex justify-between items-center"><span class="text-gray-500">Status:</span> <span id="apt-modal-status"></span></div>
            </div>

            <!-- Actions inside Drawer -->
            <div class="space-y-1.5 pt-2">
                <button type="button" onclick="window.closeModal('appointment-detail-modal'); window.showToast('Client checked in!', 'success');"
                        class="w-full btn-secondary text-xs justify-center">
                    Check In Customer
                </button>
                <button type="button" onclick="window.closeModal('appointment-detail-modal'); window.location.href='{{ route('pos.index') }}';"
                        class="w-full btn-primary text-xs justify-center">
                    Send to POS Checkout
                </button>
                <button type="button" onclick="window.closeModal('appointment-detail-modal'); window.showToast('Appointment reschedule request opened.', 'info');"
                        class="w-full text-center text-xs text-gray-500 hover:text-gray-700 py-1">
                    Reschedule Appointment
                </button>
            </div>
        </div>
        <x-slot name="footer">
            <button type="button" onclick="window.closeModal('appointment-detail-modal')" class="btn-secondary text-xs">Close</button>
        </x-slot>
    </x-modal>

    @push('scripts')
    <script>
        function setCalendarView(view, btn) {
            document.querySelectorAll('.cal-view-btn').forEach(b => {
                b.classList.remove('font-semibold', 'text-gray-900', 'bg-gray-100');
                b.classList.add('text-gray-500');
            });
            btn.classList.add('font-semibold', 'text-gray-900', 'bg-gray-100');
            btn.classList.remove('text-gray-500');
            window.showToast(`Switched calendar to ${view} view`, 'info', 1500);
        }

        let currentDateOffset = 0;
        function shiftDate(days) {
            currentDateOffset += days;
            const d = new Date();
            d.setDate(d.getDate() + currentDateOffset);
            document.getElementById('cal-current-date-label').innerText = d.toLocaleDateString('en-US', { weekday: 'long', month: 'short', day: 'numeric', year: 'numeric' });
            window.showToast('Calendar date updated', 'info', 1000);
        }

        function goToToday() {
            currentDateOffset = 0;
            const d = new Date();
            document.getElementById('cal-current-date-label').innerText = d.toLocaleDateString('en-US', { weekday: 'long', month: 'short', day: 'numeric', year: 'numeric' });
            window.showToast('Showing today schedule', 'info', 1000);
        }

        function filterCalendarByStaff(staffName) {
            window.showToast(`Filtering schedule for ${staffName}`, 'info', 1500);
        }

        function openAppointmentDetails(code, customer, service, staff, price, status) {
            document.getElementById('apt-modal-code').innerText = code;
            document.getElementById('apt-modal-customer').innerText = customer;
            document.getElementById('apt-modal-service').innerText = service;
            document.getElementById('apt-modal-staff').innerText = staff;
            document.getElementById('apt-modal-price').innerText = price;
            document.getElementById('apt-modal-status').innerHTML = `<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700">${status}</span>`;
            window.openModal('appointment-detail-modal');
        }
    </script>
    @endpush
</x-layouts.app>
