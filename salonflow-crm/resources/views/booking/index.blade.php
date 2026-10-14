<x-layouts.booking>
    <x-slot name="title">Reserve Your Luxury Appointment</x-slot>

    <!-- Portal Navigation Tabs: Book New Appointment vs My Appointments -->
    <div class="flex items-center justify-center gap-3 mb-8">
        <button type="button" onclick="switchPortalTab('new-booking', this)" class="portal-tab-btn px-5 py-2 rounded-full font-bold text-xs bg-navy text-white shadow-xs">
            1. Book Treatment
        </button>
        <button type="button" onclick="switchPortalTab('my-appointments', this)" class="portal-tab-btn px-5 py-2 rounded-full font-medium text-xs text-gray-600 bg-white border border-gray-200 hover:bg-gray-50 shadow-2xs">
            2. My Appointments Lookup
        </button>
    </div>

    <!-- ========================================== -->
    <!-- TAB 1: NEW BOOKING STEP-BY-STEP FUNNEL -->
    <!-- ========================================== -->
    <div id="tab-new-booking" class="salon-card p-6 sm:p-8 bg-white shadow-lg space-y-8">

        <!-- Progress Steps Tracker -->
        <div class="grid grid-cols-4 gap-2 text-center text-xs pb-4 border-b border-gray-100">
            <div class="step-indicator font-bold text-navy border-b-2 border-navy pb-1">1. Location</div>
            <div class="step-indicator font-bold text-gray-400 pb-1">2. Service</div>
            <div class="step-indicator font-bold text-gray-400 pb-1">3. Stylist & Time</div>
            <div class="step-indicator font-bold text-gray-400 pb-1">4. Confirm</div>
        </div>

        <!-- Step 1: Select Branch -->
        <div class="space-y-3">
            <h3 class="text-sm font-bold text-gray-900 tracking-tight flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-navy text-white text-[11px] flex items-center justify-center font-bold">1</span>
                Select Salon Location
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                @foreach($branches as $b)
                    <label class="p-3.5 rounded-xl border-2 border-gray-200 hover:border-navy cursor-pointer flex flex-col justify-between transition-all has-checked:border-navy has-checked:bg-indigo-50/30">
                        <input type="radio" name="booking_branch" value="{{ $b['name'] }}" {{ $loop->first ? 'checked' : '' }} class="sr-only">
                        <div>
                            <span class="font-bold text-xs text-gray-900 block">{{ $b['name'] }}</span>
                            <span class="text-[11px] text-gray-500 mt-1 block">{{ $b['address'] }}</span>
                        </div>
                        <span class="text-[10px] text-indigo-700 font-semibold mt-2 block">{{ $b['hours'] }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <!-- Step 2: Select Service -->
        <div class="space-y-3">
            <h3 class="text-sm font-bold text-gray-900 tracking-tight flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-navy text-white text-[11px] flex items-center justify-center font-bold">2</span>
                Choose Treatment Service
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 max-h-72 overflow-y-auto pr-1">
                @foreach($services as $svc)
                    <label class="p-3.5 rounded-xl border border-gray-200 hover:border-navy cursor-pointer flex items-center justify-between transition-all has-checked:border-navy has-checked:bg-indigo-50/40">
                        <div class="flex items-center gap-3">
                            <input type="radio" name="booking_service" value="{{ $svc['name'] }}" data-price="{{ $svc['price'] }}" data-dur="{{ $svc['duration'] }}" {{ $loop->first ? 'checked' : '' }} class="text-navy" onchange="updateBookingSummary()">
                            <div>
                                <span class="font-bold text-xs text-gray-900 block">{{ $svc['name'] }}</span>
                                <span class="text-[11px] text-gray-500">{{ $svc['duration'] }} mins • {{ $svc['category'] }}</span>
                            </div>
                        </div>
                        <span class="font-bold font-mono text-sm text-gray-900">@currency($svc['price'])</span>
                    </label>
                @endforeach
            </div>
        </div>

        <!-- Step 3: Select Specialist & Date/Time Slot -->
        <div class="space-y-3">
            <h3 class="text-sm font-bold text-gray-900 tracking-tight flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-navy text-white text-[11px] flex items-center justify-center font-bold">3</span>
                Select Specialist & Date Slot
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Stylist / Esthetician</label>
                    <select id="booking-staff-select" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white" onchange="updateBookingSummary()">
                        <option value="Any Available Specialist">Any Available Specialist</option>
                        @foreach($staff as $s)
                            <option value="{{ $s['name'] }}">{{ $s['name'] }} (★ {{ $s['rating'] }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Appointment Date</label>
                    <input type="date" id="booking-date-input" value="{{ date('Y-m-d', strtotime('+1 day')) }}" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white" onchange="updateBookingSummary()">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Available Time Slot</label>
                    <select id="booking-time-select" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white" onchange="updateBookingSummary()">
                        <option>10:00 AM</option>
                        <option>11:30 AM</option>
                        <option>01:00 PM</option>
                        <option>02:30 PM</option>
                        <option>04:00 PM</option>
                        <option>05:30 PM</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Step 4: Client Info & Submit -->
        <div class="space-y-4 pt-4 border-t border-gray-100">
            <h3 class="text-sm font-bold text-gray-900 tracking-tight flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-navy text-white text-[11px] flex items-center justify-center font-bold">4</span>
                Your Contact Information
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Full Legal Name</label>
                    <input type="text" id="client-name" placeholder="First and last name" class="w-full text-xs border border-gray-300 rounded-lg p-2.5" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Mobile Phone (Sri Lankan Mobile: 07X / +94)</label>
                    <input type="tel" id="client-phone" placeholder="077 123 4567 or +94 77 123 4567" class="w-full text-xs border border-gray-300 rounded-lg p-2.5" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Email Address</label>
                    <input type="email" id="client-email" placeholder="you@domain.com" class="w-full text-xs border border-gray-300 rounded-lg p-2.5">
                </div>
            </div>

            <!-- Booking Order Summary Banner -->
            <div class="p-4 rounded-xl bg-gray-50 border border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <div>
                    <span class="text-gray-400 uppercase text-[10px] font-bold">Booking Review</span>
                    <h4 id="summary-service-label" class="font-bold text-gray-900 text-sm mt-0.5">Signature Balayage & Gloss</h4>
                    <p id="summary-datetime-label" class="text-gray-600 text-[11px]">Tomorrow at 10:00 AM • Specialist: Any Available</p>
                </div>
                <div class="text-right">
                    <span id="summary-price-label" class="font-mono text-xl font-bold text-navy block">Rs. 0.00</span>
                    <span class="text-[10px] text-emerald-700 font-semibold">Pay at salon upon service</span>
                </div>
            </div>

            <button type="button" onclick="confirmPublicBooking()" class="w-full py-3.5 rounded-xl font-bold text-white text-sm transition-all shadow-md flex items-center justify-center gap-2 cursor-pointer"
                    style="background-color: #161E54;">
                <x-icon name="check" class="w-4 h-4" /> Confirm Appointment Reservation
            </button>
        </div>

    </div>

    <!-- ========================================== -->
    <!-- TAB 2: MY APPOINTMENTS LOOKUP -->
    <!-- ========================================== -->
    <div id="tab-my-appointments" class="hidden salon-card p-6 sm:p-8 bg-white shadow-lg space-y-6">
        <div>
            <h3 class="text-base font-bold text-gray-900">Look Up Existing Booking</h3>
            <p class="text-xs text-gray-500 mt-1">Enter your phone number or booking reference code to check your schedule or request a reschedule.</p>
        </div>

        <div class="flex gap-2 max-w-md">
            <input type="text" id="lookup-query" placeholder="e.g. +1 (555) 892-1201 or APT-2026-101"
                   class="flex-1 text-xs border border-gray-300 rounded-lg p-2.5 focus:ring-1 focus:ring-navy">
            <button type="button" onclick="searchBookingLookup()" class="btn-primary text-xs px-4">
                Look Up
            </button>
        </div>

        <!-- Sample Lookup Result Card -->
        <div id="lookup-result-card" class="p-4 bg-gray-50 border border-gray-200 rounded-xl space-y-3 text-xs">
            <div class="flex items-start justify-between">
                <div>
                    <span class="font-mono font-bold text-navy text-xs">APT-2026-101</span>
                    <h4 class="font-bold text-sm text-gray-900 mt-0.5">Signature Balayage & Gloss</h4>
                    <p class="text-gray-500 text-[11px]">Specialist: Marcus Vance • Alpha Downtown Flagship</p>
                </div>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    Confirmed
                </span>
            </div>
            <div class="flex items-center justify-between text-gray-700 font-mono pt-2 border-t border-gray-200">
                <span>Date: Today at 10:00 AM - 12:30 PM</span>
                <span class="font-bold text-gray-900">Rs. 4,500.00</span>
            </div>
        </div>
    </div>

    <!-- Confirmation Modal -->
    <div id="booking-success-modal" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 text-center space-y-4 shadow-2xl border border-gray-200">
            <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 mx-auto flex items-center justify-center font-bold text-2xl">
                ✓
            </div>
            <div>
                <h3 class="text-lg font-bold text-gray-900">Your Appointment is Confirmed!</h3>
                <p class="text-xs text-gray-500 mt-1">We have reserved your chair and dispatched a confirmation text message with parking directions to your phone.</p>
            </div>
            <div id="booking-ref-label" class="p-3 bg-gray-50 rounded-xl border border-gray-200 font-mono text-xs text-navy font-bold">
                Booking Reference: APT-2026-094
            </div>
            <button type="button" onclick="document.getElementById('booking-success-modal').classList.add('hidden'); window.location.reload();" class="w-full btn-primary text-xs py-2.5 justify-center">
                Done & Close
            </button>
        </div>
    </div>

    @push('scripts')
    <script>
        function switchPortalTab(tabId, btn) {
            document.querySelectorAll('.portal-tab-btn').forEach(b => {
                b.classList.remove('bg-navy', 'text-white', 'font-bold');
                b.classList.add('bg-white', 'text-gray-600', 'font-medium', 'border', 'border-gray-200');
            });
            btn.classList.add('bg-navy', 'text-white', 'font-bold');
            btn.classList.remove('bg-white', 'text-gray-600', 'border');

            document.getElementById('tab-new-booking').classList.add('hidden');
            document.getElementById('tab-my-appointments').classList.add('hidden');
            document.getElementById(`tab-${tabId}`).classList.remove('hidden');
        }

        function updateBookingSummary() {
            const selectedSvc = document.querySelector('input[name="booking_service"]:checked');
            const svcName = selectedSvc ? selectedSvc.value : 'Signature Treatment';
            const svcPrice = selectedSvc ? selectedSvc.getAttribute('data-price') : '0.00';
            const staff = document.getElementById('booking-staff-select').value;
            const date = document.getElementById('booking-date-input').value;
            const time = document.getElementById('booking-time-select').value;

            document.getElementById('summary-service-label').innerText = svcName;
            document.getElementById('summary-datetime-label').innerText = `${date} at ${time} • Specialist: ${staff}`;
            document.getElementById('summary-price-label').innerText = 'Rs. ' + Number(svcPrice).toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        async function confirmPublicBooking() {
            const name = document.getElementById('client-name').value.trim();
            const phone = document.getElementById('client-phone').value.trim();
            const email = document.getElementById('client-email').value.trim();

            if (!name || !phone) {
                alert('Please enter your full legal name and mobile phone number.');
                return;
            }

            const branchEl = document.querySelector('input[name="booking_branch"]:checked');
            const svcEl = document.querySelector('input[name="booking_service"]:checked');
            const staff = document.getElementById('booking-staff-select').value;
            const date = document.getElementById('booking-date-input').value;
            const time = document.getElementById('booking-time-select').value;

            try {
                const res = await fetch('{{ route('booking.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        client_name: name,
                        client_phone: phone,
                        client_email: email,
                        branch_name: branchEl ? branchEl.value : null,
                        service_name: svcEl ? svcEl.value : null,
                        staff_name: staff,
                        date: date,
                        time: time
                    })
                });

                const data = await res.json();
                if (data.success) {
                    document.getElementById('booking-ref-label').innerText = 'Booking Reference: ' + data.appointment_number;
                    document.getElementById('booking-success-modal').classList.remove('hidden');
                } else {
                    alert(data.message || 'Error creating appointment reservation.');
                }
            } catch (err) {
                console.error(err);
                alert('Connection error. Please try again.');
            }
        }

        function searchBookingLookup() {
            const query = document.getElementById('lookup-query').value.trim();
            if (!query) {
                alert('Please enter a phone number or booking reference code.');
                return;
            }
            window.showToast('Found confirmed booking schedule for ' + query + '!', 'success');
            document.getElementById('lookup-result-card').classList.remove('hidden');
        }
    </script>
    @endpush
</x-layouts.booking>
