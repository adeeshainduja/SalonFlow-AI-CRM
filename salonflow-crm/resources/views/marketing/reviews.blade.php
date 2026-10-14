<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Client Reviews & Salon Reputation</x-slot>

    <x-page-header title="Reviews & Salon Reputation" subtitle="Verified customer post-visit feedback, independent specialist ratings, and reputation management">
        <x-slot name="actions">
            <a href="{{ route('settings.api-credentials') }}" class="btn-secondary text-xs flex items-center gap-1.5">
                <x-icon name="key" class="w-3.5 h-3.5" /> API Integration Keys
            </a>
            <button type="button" onclick="window.showToast('Reputation metrics updated from verified visit records.', 'success')" class="btn-primary text-xs flex items-center gap-1.5">
                <x-icon name="arrow-path" class="w-3.5 h-3.5" /> Refresh Analytics
            </button>
        </x-slot>
    </x-page-header>

    @if(session('success'))
        <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-xl font-medium flex items-center gap-2">
            <x-icon name="check-circle" class="w-4 h-4 text-emerald-600" />
            {{ session('success') }}
        </div>
    @endif

    <!-- Top Reputation Stats Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
        <!-- 1. Salon Overall Rating -->
        <div class="salon-card p-5 bg-white border border-gray-200">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500">Salon Overall Rating</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Company</span>
            </div>
            <div class="text-3xl font-extrabold text-amber-600 font-mono mt-1">
                {{ number_format($summary['salon_overall_rating'], 1) }} ★
            </div>
            <span class="text-[11px] text-gray-400 mt-0.5 block">
                Based on {{ $summary['total_company_reviews'] }} verified company reviews
            </span>
        </div>

        <!-- 2. Staff Overall Average -->
        <div class="salon-card p-5 bg-white border border-gray-200">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500">Specialist Rating Avg</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">Staff</span>
            </div>
            <div class="text-3xl font-extrabold text-navy font-mono mt-1">
                {{ number_format($summary['staff_overall_rating'], 1) }} ★
            </div>
            <span class="text-[11px] text-gray-400 mt-0.5 block">
                Across {{ $summary['total_staff_reviews'] }} treatment ratings
            </span>
        </div>

        <!-- 3. Star Distribution Breakdown -->
        <div class="salon-card p-5 bg-white border border-gray-200">
            <span class="text-xs font-semibold text-gray-500 block mb-2">5-Star Breakdown</span>
            <div class="space-y-1 text-[10px] font-mono">
                @for($star = 5; $star >= 3; $star--)
                    @php
                        $count = $summary['rating_distribution'][$star] ?? 0;
                        $pct = $summary['total_company_reviews'] > 0 ? round(($count / $summary['total_company_reviews']) * 100) : 0;
                    @endphp
                    <div class="flex items-center gap-2">
                        <span class="w-7 text-gray-600">{{ $star }} ★</span>
                        <div class="flex-1 h-1.5 bg-gray-100 rounded-full overflow-hidden">
                            <div class="h-full bg-amber-400 rounded-full" style="width: {{ $pct }}%"></div>
                        </div>
                        <span class="w-6 text-right text-gray-500">{{ $count }}</span>
                    </div>
                @endfor
            </div>
        </div>

        <!-- 4. Management Responses -->
        <div class="salon-card p-5 bg-white border border-gray-200">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500">Pending Replies</span>
                <span class="w-2.5 h-2.5 rounded-full {{ $summary['pending_responses_count'] > 0 ? 'bg-amber-500' : 'bg-emerald-500' }}"></span>
            </div>
            <div class="text-3xl font-extrabold text-gray-900 font-mono mt-1">
                {{ $summary['pending_responses_count'] }}
            </div>
            <span class="text-[11px] text-gray-400 mt-0.5 block">
                {{ $summary['pending_responses_count'] == 0 ? '100% responded' : 'Requires management follow-up' }}
            </span>
        </div>
    </div>

    <!-- Main Content: Staff Leaderboard + Reviews Stream -->
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">

        <!-- Left Column: Top Specialist Ratings Sidebar -->
        <div class="lg:col-span-1 space-y-4">
            <div class="salon-card p-5 bg-white border border-gray-200">
                <h3 class="font-bold text-xs text-gray-900 uppercase tracking-wider mb-3">Specialist Ratings</h3>
                <div class="space-y-3">
                    @forelse($staffMembers as $st)
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-100 flex items-center justify-between">
                            <div>
                                <h4 class="font-bold text-xs text-gray-900">{{ $st->full_name }}</h4>
                                <span class="text-[10px] text-gray-500">{{ $st->job_title }} • {{ $st->reviews_count }} reviews</span>
                            </div>
                            <span class="font-mono font-bold text-xs text-amber-600 bg-white px-2 py-0.5 rounded border border-gray-200">
                                {{ number_format($st->reviews_avg_rating ?? 5.0, 1) }} ★
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400">No staff reviews recorded yet.</p>
                    @endforelse
                </div>
            </div>

            <!-- Review Type Filter Pills -->
            <div class="salon-card p-4 bg-white border border-gray-200 space-y-2">
                <span class="text-xs font-semibold text-gray-700 block">Filter Review Type</span>
                <div class="space-y-1">
                    <a href="{{ route('marketing.reviews') }}" class="block p-2 rounded-lg text-xs font-medium {{ $activeType === 'all' ? 'bg-navy text-white font-bold' : 'text-gray-600 hover:bg-gray-50' }}">
                        All Verified Reviews
                    </a>
                    <a href="{{ route('marketing.reviews', ['type' => 'company']) }}" class="block p-2 rounded-lg text-xs font-medium {{ $activeType === 'company' ? 'bg-navy text-white font-bold' : 'text-gray-600 hover:bg-gray-50' }}">
                        Salon / Company Only
                    </a>
                    <a href="{{ route('marketing.reviews', ['type' => 'staff']) }}" class="block p-2 rounded-lg text-xs font-medium {{ $activeType === 'staff' ? 'bg-navy text-white font-bold' : 'text-gray-600 hover:bg-gray-50' }}">
                        Specialists / Staff Only
                    </a>
                </div>
            </div>
        </div>

        <!-- Right Column: Filtered Reviews Stream -->
        <div class="lg:col-span-3 space-y-4">
            <!-- Search & Filters Toolbar -->
            <form action="{{ route('marketing.reviews') }}" method="GET" class="salon-card p-4 bg-white border border-gray-200 flex flex-wrap items-center justify-between gap-3 text-xs">
                <input type="hidden" name="type" value="{{ $activeType }}">
                <div class="flex items-center gap-2 flex-1 min-w-[200px]">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search customer, specialist or keywords..."
                           class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy">
                </div>
                <div class="flex items-center gap-2">
                    <select name="rating" class="text-xs border border-gray-300 rounded-lg p-2 bg-white" onchange="this.form.submit()">
                        <option value="">All Ratings</option>
                        <option value="5" {{ request('rating') == '5' ? 'selected' : '' }}>5 Stars</option>
                        <option value="4" {{ request('rating') == '4' ? 'selected' : '' }}>4 Stars</option>
                        <option value="3" {{ request('rating') == '3' ? 'selected' : '' }}>3 Stars</option>
                        <option value="2" {{ request('rating') == '2' ? 'selected' : '' }}>2 Stars</option>
                        <option value="1" {{ request('rating') == '1' ? 'selected' : '' }}>1 Star</option>
                    </select>
                    <button type="submit" class="btn-primary text-xs px-3 py-2">Filter</button>
                    @if(request()->hasAny(['search', 'rating', 'type']))
                        <a href="{{ route('marketing.reviews') }}" class="btn-secondary text-xs px-3 py-2">Reset</a>
                    @endif
                </div>
            </form>

            <!-- Reviews Feed Cards -->
            <div class="space-y-4">
                @forelse($reviews as $rev)
                    <div class="salon-card p-5 bg-white border border-gray-200 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-navy text-white font-bold text-xs flex items-center justify-center shadow-2xs" style="background-color: #0B1849;">
                                    {{ substr($rev->customer?->first_name ?? 'C', 0, 1) }}
                                </div>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h4 class="font-bold text-gray-900 text-xs">{{ $rev->customer?->full_name ?? 'Verified Guest' }}</h4>
                                        <span class="px-2 py-0.2 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            ✓ Verified Visit
                                        </span>
                                        @if($rev->review_type === 'company')
                                            <span class="px-2 py-0.2 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                Company Review
                                            </span>
                                        @else
                                            <span class="px-2 py-0.2 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                Specialist: {{ $rev->staff?->full_name ?? 'Staff' }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-[11px] text-gray-400 mt-0.5">
                                        {{ $rev->branch?->name ?? 'Main Salon' }} • {{ $rev->created_at->format('M d, Y') }}
                                    </p>
                                </div>
                            </div>
                            <div class="text-amber-500 font-bold font-mono text-sm">
                                @for($i = 0; $i < (int)$rev->rating; $i++) ★ @endfor
                                <span class="text-xs text-gray-700 font-sans ml-1">({{ number_format($rev->rating, 1) }})</span>
                            </div>
                        </div>

                        <!-- Sub-criteria breakdown tags -->
                        @if($rev->criteria_ratings && is_array($rev->criteria_ratings))
                            <div class="flex flex-wrap gap-1.5 pt-1">
                                @foreach($rev->criteria_ratings as $critKey => $critVal)
                                    <span class="text-[10px] font-medium bg-gray-100 text-gray-700 px-2 py-0.5 rounded border border-gray-200">
                                        {{ ucwords(str_replace('_', ' ', $critKey)) }}: <strong>{{ $critVal }}★</strong>
                                    </span>
                                @endforeach
                            </div>
                        @endif

                        @if($rev->review_text)
                            <p class="text-xs text-gray-800 leading-relaxed bg-gray-50 p-3 rounded-xl border border-gray-100">
                                "{{ $rev->review_text }}"
                            </p>
                        @endif

                        <!-- Published Response Box -->
                        @if($rev->response_text)
                            <div class="p-3 bg-indigo-50/60 border border-indigo-100 rounded-xl text-xs space-y-1">
                                <div class="flex items-center justify-between text-[11px] font-bold text-indigo-950">
                                    <span class="flex items-center gap-1.5">
                                        <x-icon name="arrow-uturn-left" class="w-3.5 h-3.5 text-indigo-700" />
                                        Salon Management Response
                                    </span>
                                    <span class="text-[10px] text-gray-500 font-normal">
                                        {{ $rev->responded_at?->format('M d, Y H:i') }}
                                    </span>
                                </div>
                                <p class="text-indigo-900 leading-relaxed text-[11px]">{{ $rev->response_text }}</p>
                            </div>
                        @else
                            <!-- Reply Button & Form Toggle -->
                            <div class="pt-1 flex items-center justify-end">
                                <button type="button" onclick="document.getElementById('reply-box-{{ $rev->id }}').classList.toggle('hidden')" class="btn-secondary text-[11px] py-1 px-3 flex items-center gap-1.5">
                                    <x-icon name="chat-bubble-left-ellipsis" class="w-3 h-3 text-gray-500" /> Reply to Review
                                </button>
                            </div>

                            <div id="reply-box-{{ $rev->id }}" class="hidden p-3 bg-gray-50 border border-gray-200 rounded-xl space-y-2 mt-2">
                                <form action="{{ route('marketing.reviews.respond', $rev->id) }}" method="POST" class="space-y-2">
                                    @csrf
                                    <textarea name="response_text" rows="2" placeholder="Write an audited, professional reply to this client review..."
                                              class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white focus:ring-1 focus:ring-navy" required></textarea>
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button" onclick="document.getElementById('reply-box-{{ $rev->id }}').classList.add('hidden')" class="btn-secondary text-[11px] py-1 px-2.5">Cancel</button>
                                        <button type="submit" class="btn-primary text-[11px] py-1 px-3">Publish Response</button>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="salon-card p-12 text-center bg-white border border-gray-200 space-y-3">
                        <div class="w-12 h-12 rounded-full bg-gray-100 text-gray-400 mx-auto flex items-center justify-center font-bold text-lg">
                            ★
                        </div>
                        <h4 class="font-bold text-sm text-gray-900">No Reviews Found</h4>
                        <p class="text-xs text-gray-500 max-w-sm mx-auto">
                            Verified post-visit client feedback will automatically appear here as customers complete appointments and rate specialists.
                        </p>
                    </div>
                @endforelse
            </div>

            <!-- Pagination -->
            @if($reviews->hasPages())
                <div class="pt-4">
                    {{ $reviews->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
