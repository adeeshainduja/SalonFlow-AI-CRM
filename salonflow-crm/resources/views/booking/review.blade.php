<x-layouts.booking>
    <x-slot name="title">Review Your Salon Visit</x-slot>

    <div class="max-w-2xl mx-auto space-y-6">
        <!-- Visit Info Header Card -->
        <div class="salon-card p-6 sm:p-8 bg-white border border-gray-200 shadow-sm space-y-4">
            <div class="flex items-start justify-between border-b border-gray-100 pb-4">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-600 bg-indigo-50 px-2.5 py-1 rounded-md">Verified Visit Review</span>
                    <h2 class="text-xl font-bold text-gray-900 mt-2">{{ $tenant->business_name ?? 'SalonFlow Luxury Spa' }}</h2>
                    <p class="text-xs text-gray-500 mt-0.5">{{ $eligibility['branch_name'] }} • Visited on {{ $eligibility['visit_date'] }}</p>
                </div>
                <div class="w-10 h-10 rounded-full bg-navy text-white font-bold flex items-center justify-center text-sm shadow-xs" style="background-color: #0B1849;">
                    ✓
                </div>
            </div>

            <p class="text-xs text-gray-600 leading-relaxed">
                Hello <strong>{{ $customer['name'] }}</strong>, thank you for visiting us! Please share your genuine feedback below. You can rate the salon as a whole and each specialist who provided your treatments separately.
            </p>
        </div>

        @if(session('error'))
            <div class="p-4 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xl font-medium">
                {{ session('error') }}
            </div>
        @endif

        <form action="{{ route('client-portal.review.submit', $token) }}" method="POST" class="space-y-6">
            @csrf

            <!-- ============================================== -->
            <!-- SECTION 1: SALON / COMPANY OVERALL REVIEW -->
            <!-- ============================================== -->
            <div class="salon-card p-6 sm:p-8 bg-white border border-gray-200 shadow-sm space-y-5">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-full bg-navy text-white text-xs flex items-center justify-center font-bold" style="background-color: #0B1849;">1</span>
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Salon Experience</h3>
                        <p class="text-[11px] text-gray-500">Rate the ambiance, cleanliness, and overall experience</p>
                    </div>
                </div>

                <!-- 5-Star Interactive Rating Widget -->
                <div class="p-4 bg-gray-50 rounded-xl border border-gray-100 text-center space-y-2">
                    <span class="text-xs font-semibold text-gray-700 block">Overall Salon Rating</span>
                    <div class="flex items-center justify-center gap-2" id="company-star-container">
                        @for($i = 1; $i <= 5; $i++)
                            <button type="button" onclick="setCompanyRating({{ $i }})" class="company-star text-3xl text-gray-300 hover:text-amber-400 focus:outline-none transition-colors" data-rating="{{ $i }}">
                                ★
                            </button>
                        @endfor
                    </div>
                    <input type="hidden" name="company_rating" id="company-rating-input" value="5">
                    <span id="company-rating-label" class="text-xs font-bold text-amber-600 block">5.0 / 5.0 - Excellent</span>
                </div>

                <!-- Criteria Rating Pills -->
                <div class="space-y-3 pt-2">
                    <span class="text-xs font-semibold text-gray-700 block">Detailed Salon Aspects</span>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
                        @foreach(['Cleanliness', 'Customer Service', 'Waiting Time', 'Value for Money', 'Ambiance'] as $criterion)
                            <div class="p-2.5 bg-white border border-gray-200 rounded-lg flex items-center justify-between">
                                <span class="text-[11px] text-gray-700 font-medium">{{ $criterion }}</span>
                                <select name="company_criteria[{{ Str::slug($criterion, '_') }}]" class="text-[11px] border border-gray-200 rounded bg-gray-50 p-1 font-semibold text-gray-800">
                                    <option value="5" selected>5 ★</option>
                                    <option value="4">4 ★</option>
                                    <option value="3">3 ★</option>
                                    <option value="2">2 ★</option>
                                    <option value="1">1 ★</option>
                                </select>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Optional Comments for Salon Management</label>
                    <textarea name="company_review_text" rows="2" placeholder="Tell us what you loved or how we can improve..."
                              class="w-full text-xs border border-gray-300 rounded-lg p-2.5 focus:ring-1 focus:ring-navy"></textarea>
                </div>
            </div>

            <!-- ============================================== -->
            <!-- SECTION 2: INDIVIDUAL STAFF REVIEWS -->
            <!-- ============================================== -->
            @if(!empty($eligibility['staff_opportunities']))
                <div class="space-y-4">
                    <div class="flex items-center gap-3">
                        <span class="w-7 h-7 rounded-full bg-navy text-white text-xs flex items-center justify-center font-bold" style="background-color: #0B1849;">2</span>
                        <div>
                            <h3 class="text-base font-bold text-gray-900">Your Treatment Specialists</h3>
                            <p class="text-[11px] text-gray-500">Rate each staff member who provided your treatments independently</p>
                        </div>
                    </div>

                    @foreach($eligibility['staff_opportunities'] as $idx => $st)
                        <div class="salon-card p-6 bg-white border border-gray-200 shadow-sm space-y-4">
                            <input type="hidden" name="staff_reviews[{{ $idx }}][staff_id]" value="{{ $st['staff_id'] }}">

                            <div class="flex items-start justify-between border-b border-gray-100 pb-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-indigo-50 border border-indigo-200 text-indigo-900 font-bold text-xs flex items-center justify-center">
                                        {{ substr($st['staff_name'], 0, 1) }}
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-sm text-gray-900">{{ $st['staff_name'] }}</h4>
                                        <p class="text-[11px] text-gray-500">{{ $st['job_title'] }} • Services: {{ implode(', ', $st['services_performed']) }}</p>
                                    </div>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-100">
                                    Assigned Specialist
                                </span>
                            </div>

                            <!-- Specialist Star Rating Widget -->
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-100 flex items-center justify-between">
                                <span class="text-xs font-semibold text-gray-700">Specialist Rating:</span>
                                <div class="flex items-center gap-1.5" id="staff-star-container-{{ $idx }}">
                                    @for($i = 1; $i <= 5; $i++)
                                        <button type="button" onclick="setStaffRating({{ $idx }}, {{ $i }})" class="staff-star-{{ $idx }} text-2xl text-amber-400 hover:text-amber-500 focus:outline-none transition-colors" data-rating="{{ $i }}">
                                            ★
                                        </button>
                                    @endfor
                                    <input type="hidden" name="staff_reviews[{{ $idx }}][rating]" id="staff-rating-input-{{ $idx }}" value="5">
                                </div>
                            </div>

                            <!-- Specialist Criteria -->
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
                                @foreach(['Professionalism', 'Service Quality', 'Communication', 'Punctuality'] as $stCrit)
                                    <div class="p-2 bg-white border border-gray-200 rounded-lg flex items-center justify-between">
                                        <span class="text-[10px] text-gray-600 font-medium">{{ $stCrit }}</span>
                                        <select name="staff_reviews[{{ $idx }}][criteria][{{ Str::slug($stCrit, '_') }}]" class="text-[10px] border border-gray-200 rounded bg-gray-50 p-1 font-semibold text-gray-800">
                                            <option value="5" selected>5 ★</option>
                                            <option value="4">4 ★</option>
                                            <option value="3">3 ★</option>
                                            <option value="2">2 ★</option>
                                            <option value="1">1 ★</option>
                                        </select>
                                    </div>
                                @endforeach
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-gray-700 mb-1">Feedback for {{ $st['staff_name'] }} (Optional)</label>
                                <textarea name="staff_reviews[{{ $idx }}][review_text]" rows="2" placeholder="Compliment their work or share specific service feedback..."
                                          class="w-full text-xs border border-gray-300 rounded-lg p-2.5 focus:ring-1 focus:ring-navy"></textarea>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- Submit Action -->
            <button type="submit" class="w-full py-4 rounded-xl font-bold text-white text-sm transition-all shadow-md flex items-center justify-center gap-2 cursor-pointer hover:opacity-95"
                    style="background-color: #0B1849;">
                <x-icon name="check" class="w-4 h-4 text-white" />
                Submit Verified Feedback
            </button>
        </form>
    </div>

    @push('scripts')
    <script>
        function setCompanyRating(val) {
            document.getElementById('company-rating-input').value = val;
            const stars = document.querySelectorAll('.company-star');
            stars.forEach((s, idx) => {
                if (idx < val) {
                    s.classList.remove('text-gray-300');
                    s.classList.add('text-amber-400');
                } else {
                    s.classList.remove('text-amber-400');
                    s.classList.add('text-gray-300');
                }
            });
            const labels = {
                5: '5.0 / 5.0 - Excellent',
                4: '4.0 / 5.0 - Very Good',
                3: '3.0 / 5.0 - Average',
                2: '2.0 / 5.0 - Poor',
                1: '1.0 / 5.0 - Terrible'
            };
            document.getElementById('company-rating-label').innerText = labels[val] || `${val}.0 / 5.0`;
        }

        function setStaffRating(staffIdx, val) {
            document.getElementById(`staff-rating-input-${staffIdx}`).value = val;
            const stars = document.querySelectorAll(`.staff-star-${staffIdx}`);
            stars.forEach((s, idx) => {
                if (idx < val) {
                    s.classList.remove('text-gray-300');
                    s.classList.add('text-amber-400');
                } else {
                    s.classList.remove('text-amber-400');
                    s.classList.add('text-gray-300');
                }
            });
        }

        // Initialize default stars
        document.addEventListener('DOMContentLoaded', () => {
            setCompanyRating(5);
        });
    </script>
    @endpush
</x-layouts.booking>
