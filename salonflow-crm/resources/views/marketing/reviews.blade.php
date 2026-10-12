<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Client Reviews & Reputation</x-slot>

    <x-page-header title="Reviews & Salon Reputation" subtitle="Google Business Reviews, internal post-visit surveys, and AI automated review reply generator">
        <x-slot name="actions">
            <button type="button" onclick="window.showToast('Reputation sync complete: 4.95 Average Star Rating across all channels!', 'success')" class="btn-primary text-xs">
                Sync Google Reviews
            </button>
        </x-slot>
    </x-page-header>

    <!-- Top Reputation Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="salon-card p-4">
            <span class="text-xs font-semibold text-gray-500">Overall Rating</span>
            <div class="text-3xl font-extrabold text-amber-600 font-mono mt-1">4.95 ★</div>
            <span class="text-[11px] text-gray-400">Based on 428 verified client reviews</span>
        </div>
        <div class="salon-card p-4">
            <span class="text-xs font-semibold text-gray-500">Positive Sentiment Score</span>
            <div class="text-3xl font-extrabold text-emerald-700 font-mono mt-1">98.2%</div>
            <span class="text-[11px] text-emerald-600 font-semibold">+1.4% vs last quarter</span>
        </div>
        <div class="salon-card p-4">
            <span class="text-xs font-semibold text-gray-500">AI Response Rate</span>
            <div class="text-3xl font-extrabold text-navy font-mono mt-1">100%</div>
            <span class="text-[11px] text-gray-400">Average reply turnaround: 4 minutes</span>
        </div>
    </div>

    <!-- Reviews Stream -->
    <div class="space-y-4">
        @foreach($reviews as $rev)
            <div class="salon-card p-5 space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-full bg-navy text-white font-bold text-xs flex items-center justify-center">
                            {{ substr($rev['customer'], 0, 1) }}
                        </div>
                        <div>
                            <h4 class="font-bold text-gray-900 text-xs">{{ $rev['customer'] }}</h4>
                            <p class="text-[11px] text-gray-400">{{ $rev['source'] }} • {{ $rev['date'] }} • Stylist: {{ $rev['staff'] }}</p>
                        </div>
                    </div>
                    <div class="text-amber-500 font-bold text-xs">
                        @for($i=0; $i<$rev['rating']; $i++) ★ @endfor
                    </div>
                </div>

                <p class="text-xs text-gray-800 leading-relaxed bg-gray-50 p-3 rounded-lg border border-gray-100">
                    "{{ $rev['comment'] }}"
                </p>

                <!-- AI Response Generator Box -->
                <div class="p-3 bg-indigo-50/50 border border-indigo-100 rounded-lg text-xs space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-indigo-950 flex items-center gap-1.5 text-[11px]">
                            <x-icon name="sparkles" class="w-3.5 h-3.5 text-indigo-600" />
                            AI Generated Published Reply:
                        </span>
                        <span class="text-[10px] text-emerald-700 font-bold bg-white px-1.5 py-0.2 rounded border border-emerald-200">Published to Google</span>
                    </div>
                    <p class="text-indigo-900 leading-relaxed text-[11px]">{{ $rev['ai_reply'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</x-layouts.app>
