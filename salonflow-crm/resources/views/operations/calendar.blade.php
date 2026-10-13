<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Appointment Calendar</x-slot>

    <!-- Header & Controls -->
    <x-page-header title="Appointment Calendar" subtitle="Interactive schedule by time, station, and stylist">
        <x-slot name="actions">
            <!-- View Mode Switcher -->
            <div class="inline-flex items-center p-1 rounded-lg bg-white border border-[#E5E7EB] text-xs shadow-2xs">
                <button type="button" id="btn-view-day" onclick="setCalendarView('day')" class="cal-view-btn px-3 py-1 rounded-md font-semibold text-white bg-[#161E54] transition-all">Day View</button>
                <button type="button" id="btn-view-week" onclick="setCalendarView('week')" class="cal-view-btn px-3 py-1 rounded-md font-medium text-[#4A4A4A] hover:text-[#111111] transition-all">Week View</button>
                <button type="button" id="btn-view-month" onclick="setCalendarView('month')" class="cal-view-btn px-3 py-1 rounded-md font-medium text-[#4A4A4A] hover:text-[#111111] transition-all">Month View</button>
                <button type="button" id="btn-view-staff" onclick="setCalendarView('staff')" class="cal-view-btn px-3 py-1 rounded-md font-medium text-[#4A4A4A] hover:text-[#111111] transition-all">Staff Columns</button>
            </div>

            <!-- Date Navigator -->
            <div class="flex items-center gap-1 bg-white border border-[#E5E7EB] rounded-lg p-1 text-xs shadow-2xs">
                <button type="button" onclick="shiftDate(-1)" class="p-1 hover:bg-gray-100 rounded text-[#4A4A4A] transition-colors" title="Previous">◀</button>
                <span id="cal-current-date-label" class="px-2 font-bold text-[#111111] min-w-[140px] text-center select-none">{{ now()->format('l, M d, Y') }}</span>
                <button type="button" onclick="shiftDate(1)" class="p-1 hover:bg-gray-100 rounded text-[#4A4A4A] transition-colors" title="Next">▶</button>
                <button type="button" onclick="goToToday()" class="ml-1 text-[11px] bg-gray-50 hover:bg-gray-100 border border-[#E5E7EB] px-2 py-0.5 rounded font-medium text-[#111111] transition-colors">Today</button>
            </div>

            <!-- Staff Filter -->
            <select id="cal-staff-filter" onchange="filterCalendarByStaff(this.value)" class="text-xs bg-white border border-[#E5E7EB] rounded-lg p-2 shadow-2xs font-medium text-[#111111] focus:ring-1 focus:ring-[#161E54]">
                <option value="all">All Stylists ({{ count($staff) }})</option>
                @foreach($staff as $s)
                    <option value="{{ $s['id'] }}">{{ $s['name'] }} ({{ $s['role'] ?? 'Stylist' }})</option>
                @endforeach
            </select>

            <button type="button" onclick="window.openModal('quick-modal-appointment')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> New Booking
            </button>
        </x-slot>
    </x-page-header>

    <!-- Real Conflict Warning Banner (Only displayed when real conflicts exist) -->
    <div id="conflict-warning-banner" class="hidden mb-4 p-3 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900 flex items-center justify-between">
        <div class="flex items-center gap-2">
            <x-icon name="alert-triangle" class="w-4 h-4 text-amber-600 shrink-0" />
            <span id="conflict-warning-text"></span>
        </div>
        <button type="button" onclick="document.getElementById('conflict-warning-banner').classList.add('hidden')" class="text-amber-700 font-semibold hover:underline text-[11px]">Dismiss</button>
    </div>

    <!-- Calendar Container -->
    <div id="calendar-container" class="salon-card overflow-hidden bg-white border border-[#E5E7EB] rounded-xl shadow-xs">
        <!-- Rendered dynamically by JavaScript -->
    </div>

    <!-- Appointment Details Drawer / Modal -->
    <x-modal id="appointment-detail-modal" title="Appointment Details" maxWidth="max-w-md" subtitle="Manage scheduled client booking">
        <div class="space-y-3.5 text-xs">
            <div class="p-3.5 bg-gray-50 rounded-xl border border-[#E5E7EB] space-y-2">
                <div class="flex justify-between items-center">
                    <span class="text-[#4A4A4A]">Booking Code:</span>
                    <strong id="apt-modal-code" class="font-mono text-[#111111]"></strong>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-[#4A4A4A]">Customer:</span>
                    <div class="text-right">
                        <strong id="apt-modal-customer" class="text-[#111111] block"></strong>
                        <span id="apt-modal-phone" class="text-[11px] text-[#4A4A4A]"></span>
                    </div>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-[#4A4A4A]">Service:</span>
                    <span id="apt-modal-service" class="font-semibold text-[#111111]"></span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-[#4A4A4A]">Assigned Stylist:</span>
                    <span id="apt-modal-staff" class="font-medium text-[#111111]"></span>
                </div>
                <div id="apt-modal-room-row" class="flex justify-between items-center hidden">
                    <span class="text-[#4A4A4A]">Room / Station:</span>
                    <span id="apt-modal-room" class="font-medium text-[#111111]"></span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-[#4A4A4A]">Scheduled Date & Time:</span>
                    <span id="apt-modal-datetime" class="font-medium text-[#111111]"></span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-[#4A4A4A]">Estimated Total:</span>
                    <strong id="apt-modal-price" class="font-mono text-[#111111] text-sm"></strong>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-[#4A4A4A]">Status:</span>
                    <span id="apt-modal-status"></span>
                </div>
                <div id="apt-modal-notes-box" class="pt-2 border-t border-gray-200 hidden">
                    <span class="text-[#4A4A4A] block mb-1 font-semibold text-[11px]">Special Notes:</span>
                    <p id="apt-modal-notes" class="text-[11px] text-gray-700 bg-white p-2 rounded border border-gray-200"></p>
                </div>
            </div>

            <!-- Actions inside Drawer -->
            <div class="space-y-2 pt-1">
                <form id="apt-checkin-form" method="POST" action="" class="w-full">
                    @csrf
                    <input type="hidden" name="status" value="checked_in">
                    <button type="submit" class="w-full btn-secondary text-xs justify-center">
                        Check In Customer
                    </button>
                </form>
                <a href="{{ route('pos.index') }}" class="w-full btn-primary text-xs justify-center flex items-center gap-1.5">
                    Send to POS Checkout
                </a>
            </div>
        </div>
        <x-slot name="footer">
            <button type="button" onclick="window.closeModal('appointment-detail-modal')" class="btn-secondary text-xs">Close</button>
        </x-slot>
    </x-modal>

    @push('scripts')
    <script>
        // Data injected from backend controller (Only authentic MySQL records)
        const appointments = @json($appointments);
        const staffList = @json($staff);
        const currentTenant = @json($currentTenant);

        let currentView = 'day';
        let currentDate = new Date();
        let selectedStaffFilter = 'all';

        const hours = [
            '08:00 AM', '09:00 AM', '10:00 AM', '11:00 AM',
            '12:00 PM', '01:00 PM', '02:00 PM', '03:00 PM',
            '04:00 PM', '05:00 PM', '06:00 PM', '07:00 PM', '08:00 PM'
        ];

        function toDateString(d) {
            const year = d.getFullYear();
            const month = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        }

        function getMonday(d) {
            const date = new Date(d);
            const day = date.getDay();
            const diff = date.getDate() - day + (day === 0 ? -6 : 1);
            return new Date(date.setDate(diff));
        }

        function getWeekDays(d) {
            const monday = getMonday(d);
            const days = [];
            for (let i = 0; i < 7; i++) {
                const next = new Date(monday);
                next.setDate(monday.getDate() + i);
                days.push(next);
            }
            return days;
        }

        function setCalendarView(view) {
            currentView = view;
            document.querySelectorAll('.cal-view-btn').forEach(btn => {
                btn.classList.remove('font-semibold', 'text-white', 'bg-[#161E54]');
                btn.classList.add('font-medium', 'text-[#4A4A4A]');
            });
            const activeBtn = document.getElementById(`btn-view-${view}`);
            if (activeBtn) {
                activeBtn.classList.remove('font-medium', 'text-[#4A4A4A]');
                activeBtn.classList.add('font-semibold', 'text-white', 'bg-[#161E54]');
            }
            renderCalendar();
        }

        function shiftDate(step) {
            if (currentView === 'day' || currentView === 'staff') {
                currentDate.setDate(currentDate.getDate() + step);
            } else if (currentView === 'week') {
                currentDate.setDate(currentDate.getDate() + (step * 7));
            } else if (currentView === 'month') {
                currentDate.setMonth(currentDate.getMonth() + step);
            }
            renderCalendar();
        }

        function goToToday() {
            currentDate = new Date();
            renderCalendar();
        }

        function filterCalendarByStaff(staffId) {
            selectedStaffFilter = staffId;
            renderCalendar();
        }

        function getFilteredAppointments() {
            return appointments.filter(apt => {
                if (selectedStaffFilter !== 'all') {
                    if (String(apt.staff_id) !== String(selectedStaffFilter)) {
                        return false;
                    }
                }
                return true;
            });
        }

        function updateDateLabel() {
            const labelEl = document.getElementById('cal-current-date-label');
            if (!labelEl) return;

            if (currentView === 'day' || currentView === 'staff') {
                labelEl.innerText = currentDate.toLocaleDateString('en-US', {
                    weekday: 'short', month: 'short', day: 'numeric', year: 'numeric'
                });
            } else if (currentView === 'week') {
                const weekDays = getWeekDays(currentDate);
                const start = weekDays[0].toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                const end = weekDays[6].toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
                labelEl.innerText = `${start} – ${end}`;
            } else if (currentView === 'month') {
                labelEl.innerText = currentDate.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
            }
        }

        function renderCalendar() {
            updateDateLabel();
            const container = document.getElementById('calendar-container');
            if (!container) return;

            if (currentView === 'day') {
                renderDayView(container);
            } else if (currentView === 'week') {
                renderWeekView(container);
            } else if (currentView === 'month') {
                renderMonthView(container);
            } else if (currentView === 'staff') {
                renderStaffView(container);
            }
        }

        // 1. DAY VIEW
        function renderDayView(container) {
            const dateStr = toDateString(currentDate);
            const filtered = getFilteredAppointments().filter(apt => apt.date === dateStr);

            let emptyBanner = '';
            if (filtered.length === 0) {
                emptyBanner = `
                    <div class="p-8 text-center bg-[#F7F8FB] border-b border-[#E5E7EB]">
                        <div class="w-12 h-12 mx-auto mb-2 rounded-full bg-white border border-[#E5E7EB] flex items-center justify-center text-xl shadow-2xs">📅</div>
                        <h3 class="text-sm font-bold text-[#111111] mb-1">No appointments scheduled.</h3>
                        <p class="text-xs text-[#4A4A4A] mb-3">There are no bookings on this date. Click below to add a reservation.</p>
                        <button type="button" onclick="window.openModal('quick-modal-appointment')" class="btn-primary text-xs inline-flex items-center gap-1.5">
                            + New Booking
                        </button>
                    </div>
                `;
            }

            let rowsHtml = '';
            hours.forEach(hour => {
                // Find appointments in this hour slot
                const slotAppointments = filtered.filter(apt => {
                    return apt.hour_slot === hour || (apt.time && apt.time.startsWith(hour.slice(0, 2)));
                });

                let cellContent = '';
                if (slotAppointments.length > 0) {
                    cellContent = slotAppointments.map(apt => `
                        <div class="p-2.5 mb-1.5 rounded-lg border text-xs shadow-2xs cursor-pointer transition-all hover:scale-[1.01] ${getStatusClasses(apt.status_raw)}"
                             onclick="openAppointmentDetails(${JSON.stringify(apt).replace(/"/g, '&quot;')})">
                            <div class="flex justify-between items-start mb-1">
                                <span class="font-bold text-[#111111] truncate">${escapeHtml(apt.customer_name)}</span>
                                <span class="text-[10px] font-mono font-bold text-gray-700">${escapeHtml(apt.time)}</span>
                            </div>
                            <div class="text-[11px] text-[#4A4A4A] flex items-center gap-2">
                                <span>${escapeHtml(apt.service)} (${apt.duration}m)</span>
                                <span>•</span>
                                <span class="font-medium">${escapeHtml(apt.staff)}</span>
                                ${apt.room ? `<span>•</span> <span class="text-gray-500">${escapeHtml(apt.room)}</span>` : ''}
                            </div>
                            <div class="mt-1.5 flex justify-between items-center text-[10px]">
                                <span class="font-mono font-semibold text-[#161E54]">${apt.price}</span>
                                <span class="px-1.5 py-0.5 rounded font-semibold text-[9px] ${getStatusBadge(apt.status_raw)}">${escapeHtml(apt.status)}</span>
                            </div>
                        </div>
                    `).join('');
                } else {
                    if (staffList.length > 0) {
                        cellContent = `
                            <button type="button" onclick="openBookingAtTime('${hour}')"
                                    class="w-full h-11 border border-dashed border-gray-200 rounded-lg flex items-center justify-center text-[11px] text-gray-400 hover:border-[#161E54] hover:text-[#161E54] transition-colors">
                                + Book at ${hour}
                            </button>
                        `;
                    } else {
                        cellContent = `
                            <div class="w-full h-11 border border-dashed border-gray-100 rounded-lg flex items-center justify-center text-[11px] text-gray-300">
                                Operating Hour (${hour})
                            </div>
                        `;
                    }
                }

                rowsHtml += `
                    <div class="grid grid-cols-12 divide-x divide-gray-100 min-h-[58px] hover:bg-gray-50/20 transition-colors">
                        <div class="col-span-2 sm:col-span-1 p-2.5 text-right font-mono text-[11px] text-[#4A4A4A] select-none bg-gray-50/40">
                            ${hour}
                        </div>
                        <div class="col-span-10 sm:col-span-11 p-2">
                            ${cellContent}
                        </div>
                    </div>
                `;
            });

            container.innerHTML = `
                ${emptyBanner}
                <div class="divide-y divide-gray-100 text-xs">
                    ${rowsHtml}
                </div>
            `;
        }

        // 2. WEEK VIEW
        function renderWeekView(container) {
            const weekDays = getWeekDays(currentDate);
            const weekAppointments = getFilteredAppointments();
            const todayStr = toDateString(new Date());

            // Header Row (7 days)
            let headerHtml = `
                <div class="grid grid-cols-8 border-b border-[#E5E7EB] bg-gray-50/75 text-xs text-center font-bold text-[#111111] divide-x divide-[#E5E7EB]">
                    <div class="py-3 px-2 text-[#4A4A4A] font-mono text-[11px] uppercase">Time</div>
            `;

            weekDays.forEach(d => {
                const dateStr = toDateString(d);
                const isToday = (dateStr === todayStr);
                const dayName = d.toLocaleDateString('en-US', { weekday: 'short' });
                const dayNum = d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                headerHtml += `
                    <div class="py-2.5 px-1 flex flex-col items-center justify-center ${isToday ? 'bg-blue-50/70 text-[#161E54]' : ''}">
                        <span class="text-[11px] font-bold">${dayName}</span>
                        <span class="text-[10px] font-normal text-[#4A4A4A]">${dayNum}</span>
                    </div>
                `;
            });
            headerHtml += `</div>`;

            // Rows by hour
            let rowsHtml = '';
            hours.forEach(hour => {
                let colsHtml = `
                    <div class="p-2 text-right font-mono text-[11px] text-[#4A4A4A] select-none bg-gray-50/40">
                        ${hour}
                    </div>
                `;

                weekDays.forEach(d => {
                    const dateStr = toDateString(d);
                    const dayApts = weekAppointments.filter(apt => {
                        return apt.date === dateStr && (apt.hour_slot === hour || (apt.time && apt.time.startsWith(hour.slice(0, 2))));
                    });

                    let cellApts = '';
                    if (dayApts.length > 0) {
                        cellApts = dayApts.map(apt => `
                            <div class="p-1.5 mb-1 rounded border text-[10px] shadow-2xs cursor-pointer truncate transition-all hover:scale-[1.02] ${getStatusClasses(apt.status_raw)}"
                                 onclick="openAppointmentDetails(${JSON.stringify(apt).replace(/"/g, '&quot;')})">
                                <div class="font-bold truncate text-[#111111]">${escapeHtml(apt.customer_name)}</div>
                                <div class="text-[9px] text-[#4A4A4A] truncate">${escapeHtml(apt.service)}</div>
                                <span class="inline-block mt-0.5 text-[8px] font-semibold px-1 rounded ${getStatusBadge(apt.status_raw)}">${escapeHtml(apt.status)}</span>
                            </div>
                        `).join('');
                    }

                    colsHtml += `
                        <div class="p-1 min-h-[58px] relative hover:bg-gray-50/40 transition-colors">
                            ${cellApts}
                        </div>
                    `;
                });

                rowsHtml += `
                    <div class="grid grid-cols-8 divide-x divide-gray-100 min-h-[58px]">
                        ${colsHtml}
                    </div>
                `;
            });

            let emptyWeekBanner = '';
            if (weekAppointments.length === 0) {
                emptyWeekBanner = `
                    <div class="p-4 text-center bg-[#F7F8FB] border-b border-[#E5E7EB]">
                        <h3 class="text-xs font-bold text-[#111111]">No appointments scheduled.</h3>
                    </div>
                `;
            }

            container.innerHTML = `
                ${emptyWeekBanner}
                ${headerHtml}
                <div class="divide-y divide-gray-100 text-xs">
                    ${rowsHtml}
                </div>
            `;
        }

        // 3. MONTH VIEW
        function renderMonthView(container) {
            const year = currentDate.getFullYear();
            const month = currentDate.getMonth();
            const firstDay = new Date(year, month, 1);
            const lastDay = new Date(year, month + 1, 0);
            const totalDays = lastDay.getDate();
            const startDayIndex = (firstDay.getDay() + 6) % 7; // Monday = 0
            const todayStr = toDateString(new Date());

            const monthAppointments = getFilteredAppointments();

            let gridHtml = `
                <div class="grid grid-cols-7 border-b border-[#E5E7EB] bg-gray-50 text-center text-xs font-bold text-[#111111] divide-x divide-[#E5E7EB]">
                    <div class="py-2.5">Mon</div>
                    <div class="py-2.5">Tue</div>
                    <div class="py-2.5">Wed</div>
                    <div class="py-2.5">Thu</div>
                    <div class="py-2.5">Fri</div>
                    <div class="py-2.5">Sat</div>
                    <div class="py-2.5">Sun</div>
                </div>
                <div class="grid grid-cols-7 divide-x divide-y divide-[#E5E7EB] text-xs">
            `;

            // Leading blanks
            for (let i = 0; i < startDayIndex; i++) {
                gridHtml += `<div class="p-2 min-h-[92px] bg-gray-50/40 text-gray-300"></div>`;
            }

            // Days of the month
            for (let day = 1; day <= totalDays; day++) {
                const cellDate = new Date(year, month, day);
                const cellDateStr = toDateString(cellDate);
                const isToday = (cellDateStr === todayStr);

                const dayApts = monthAppointments.filter(apt => apt.date === cellDateStr);

                let aptsHtml = '';
                if (dayApts.length > 0) {
                    aptsHtml = `
                        <div class="mt-1 space-y-1">
                            ${dayApts.slice(0, 3).map(apt => `
                                <div class="px-1.5 py-0.5 rounded text-[10px] truncate border font-medium ${getStatusClasses(apt.status_raw)}"
                                     onclick="event.stopPropagation(); openAppointmentDetails(${JSON.stringify(apt).replace(/"/g, '&quot;')})">
                                    ${escapeHtml(apt.customer_name)} • ${escapeHtml(apt.service)}
                                </div>
                            `).join('')}
                            ${dayApts.length > 3 ? `<span class="text-[9px] text-[#4A4A4A] font-bold block">+${dayApts.length - 3} more</span>` : ''}
                        </div>
                    `;
                }

                gridHtml += `
                    <div class="p-2 min-h-[92px] hover:bg-gray-50/70 transition-colors cursor-pointer ${isToday ? 'bg-blue-50/30' : ''}"
                         onclick="selectDateAndSwitchToDay('${cellDateStr}')">
                        <div class="flex justify-between items-center">
                            <span class="font-bold text-[11px] ${isToday ? 'w-5 h-5 rounded-full bg-[#161E54] text-white flex items-center justify-center' : 'text-[#111111]'}">
                                ${day}
                            </span>
                            ${dayApts.length > 0 ? `<span class="text-[10px] font-bold text-[#161E54]">${dayApts.length} apt</span>` : ''}
                        </div>
                        ${aptsHtml}
                    </div>
                `;
            }

            gridHtml += `</div>`;
            container.innerHTML = gridHtml;
        }

        // 4. STAFF COLUMNS VIEW
        function renderStaffView(container) {
            if (staffList.length === 0) {
                container.innerHTML = `
                    <div class="p-12 text-center bg-white rounded-xl">
                        <div class="w-14 h-14 mx-auto mb-3 rounded-full bg-slate-100 flex items-center justify-center text-2xl shadow-2xs">👥</div>
                        <h3 class="text-sm font-bold text-[#111111] mb-1">No staff available</h3>
                        <p class="text-xs text-[#4A4A4A] max-w-md mx-auto mb-4">Add staff members to manage individual stylist columns and schedules.</p>
                        <a href="{{ route('operations.staff') }}" class="btn-primary text-xs inline-flex items-center gap-1.5">
                            Manage Staff Directory
                        </a>
                    </div>
                `;
                return;
            }

            const dateStr = toDateString(currentDate);
            const dayAppointments = appointments.filter(apt => apt.date === dateStr);

            // Columns Header
            let colCount = staffList.length + 1;
            let headerHtml = `
                <div class="grid grid-cols-${colCount} border-b border-[#E5E7EB] bg-gray-50/75 text-xs text-center font-bold text-[#111111] divide-x divide-[#E5E7EB]"
                     style="grid-template-columns: 80px repeat(${staffList.length}, minmax(140px, 1fr));">
                    <div class="py-3 px-2 text-[#4A4A4A] font-mono text-[11px] uppercase">Time</div>
            `;

            staffList.forEach(s => {
                headerHtml += `
                    <div class="py-2 px-2 flex flex-col items-center justify-center">
                        <span class="truncate text-[#111111] font-bold">${escapeHtml(s.name)}</span>
                        <span class="text-[10px] font-normal text-[#4A4A4A]">${escapeHtml(s.role || 'Stylist')}</span>
                    </div>
                `;
            });
            headerHtml += `</div>`;

            // Hourly Rows
            let rowsHtml = '';
            hours.forEach(hour => {
                let colsHtml = `
                    <div class="p-2 text-right font-mono text-[11px] text-[#4A4A4A] select-none bg-gray-50/40">
                        ${hour}
                    </div>
                `;

                staffList.forEach(s => {
                    const staffApts = dayAppointments.filter(apt => {
                        return String(apt.staff_id) === String(s.id) && (apt.hour_slot === hour || (apt.time && apt.time.startsWith(hour.slice(0, 2))));
                    });

                    let cellContent = '';
                    if (staffApts.length > 0) {
                        cellContent = staffApts.map(apt => `
                            <div class="p-1.5 rounded border text-[11px] shadow-2xs cursor-pointer transition-all hover:scale-[1.01] ${getStatusClasses(apt.status_raw)}"
                                 onclick="openAppointmentDetails(${JSON.stringify(apt).replace(/"/g, '&quot;')})">
                                <div class="font-bold text-[#111111] truncate">${escapeHtml(apt.customer_name)}</div>
                                <div class="text-[10px] text-[#4A4A4A] truncate">${escapeHtml(apt.service)}</div>
                                <div class="mt-1 flex justify-between items-center text-[9px]">
                                    <span class="font-mono font-bold">${apt.price}</span>
                                    <span class="px-1 py-0.2 rounded font-semibold ${getStatusBadge(apt.status_raw)}">${escapeHtml(apt.status)}</span>
                                </div>
                            </div>
                        `).join('');
                    }

                    colsHtml += `
                        <div class="p-1 min-h-[58px] relative hover:bg-gray-50/30 transition-colors">
                            ${cellContent}
                        </div>
                    `;
                });

                rowsHtml += `
                    <div class="grid divide-x divide-gray-100 min-h-[58px]"
                         style="grid-template-columns: 80px repeat(${staffList.length}, minmax(140px, 1fr));">
                        ${colsHtml}
                    </div>
                `;
            });

            container.innerHTML = `
                ${headerHtml}
                <div class="divide-y divide-gray-100 text-xs">
                    ${rowsHtml}
                </div>
            `;
        }

        function selectDateAndSwitchToDay(dateStr) {
            currentDate = new Date(dateStr + 'T00:00:00');
            setCalendarView('day');
        }

        function openBookingAtTime(hour) {
            window.openModal('quick-modal-appointment');
        }

        function openAppointmentDetails(apt) {
            document.getElementById('apt-modal-code').innerText = apt.code || 'APT';
            document.getElementById('apt-modal-customer').innerText = apt.customer_name || 'Walk-in Guest';
            document.getElementById('apt-modal-phone').innerText = apt.customer_phone || '';
            document.getElementById('apt-modal-service').innerText = `${apt.service} (${apt.duration} mins)`;
            document.getElementById('apt-modal-staff').innerText = apt.staff || 'Any Stylist';

            const roomRow = document.getElementById('apt-modal-room-row');
            if (apt.room) {
                document.getElementById('apt-modal-room').innerText = apt.room;
                roomRow.classList.remove('hidden');
            } else {
                roomRow.classList.add('hidden');
            }

            document.getElementById('apt-modal-datetime').innerText = `${apt.date} at ${apt.time}`;
            document.getElementById('apt-modal-price').innerText = apt.price || 'Rs. 0.00';
            document.getElementById('apt-modal-status').innerHTML = `<span class="px-2 py-0.5 rounded text-[10px] font-bold ${getStatusBadge(apt.status_raw)}">${apt.status}</span>`;

            const notesBox = document.getElementById('apt-modal-notes-box');
            if (apt.notes) {
                document.getElementById('apt-modal-notes').innerText = apt.notes;
                notesBox.classList.remove('hidden');
            } else {
                notesBox.classList.add('hidden');
            }

            const checkinForm = document.getElementById('apt-checkin-form');
            checkinForm.action = `/operations/appointments/${apt.id}/status`;

            window.openModal('appointment-detail-modal');
        }

        function getStatusClasses(status) {
            const s = (status || '').toLowerCase();
            if (s === 'completed' || s === 'confirmed') return 'bg-emerald-50/80 border-emerald-200 text-emerald-950';
            if (s === 'in_service' || s === 'checked_in') return 'bg-blue-50/80 border-blue-200 text-blue-950';
            if (s === 'cancelled' || s === 'no_show') return 'bg-rose-50/80 border-rose-200 text-rose-950 opacity-60';
            return 'bg-amber-50/80 border-amber-200 text-amber-950';
        }

        function getStatusBadge(status) {
            const s = (status || '').toLowerCase();
            if (s === 'completed' || s === 'confirmed') return 'bg-emerald-100 text-emerald-800';
            if (s === 'in_service' || s === 'checked_in') return 'bg-blue-100 text-blue-800';
            if (s === 'cancelled' || s === 'no_show') return 'bg-rose-100 text-rose-800';
            return 'bg-amber-100 text-amber-800';
        }

        function escapeHtml(text) {
            if (!text) return '';
            const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
            return String(text).replace(/[&<>"']/g, m => map[m]);
        }

        // Initialize on load
        document.addEventListener('DOMContentLoaded', () => {
            renderCalendar();
        });
    </script>
    @endpush
</x-layouts.app>
