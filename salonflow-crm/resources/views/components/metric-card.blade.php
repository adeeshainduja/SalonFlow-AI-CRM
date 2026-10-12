@props([
    'label',
    'value',
    'icon' => 'currency-dollar',
    'change' => null,
    'trend' => 'up',
    'trendPositive' => true,
    'periodText' => '',
    'tooltip' => ''
])

@php
    $isPositive = $trendPositive;
    $trendColor = $trend === 'neutral'
        ? 'text-gray-600 bg-gray-100 border-gray-200'
        : ($isPositive ? 'text-emerald-700 bg-emerald-50 border-emerald-200' : 'text-rose-700 bg-rose-50 border-rose-200');
@endphp

<div class="salon-card salon-card-hover p-4 bg-white border border-gray-200 rounded-xl relative group h-full flex flex-col justify-between transition-all duration-150">
    <!-- Top Section: Label & Icon -->
    <div>
        <div class="flex items-start justify-between gap-2 mb-2">
            <span class="text-xs font-semibold text-gray-500 leading-tight" title="{{ $label }}">
                {{ $label }}
            </span>
            <div class="w-8 h-8 rounded-lg bg-gray-50 flex items-center justify-center text-navy shrink-0 border border-gray-100 group-hover:bg-navy group-hover:text-white transition-colors">
                <x-icon :name="$icon" class="w-4 h-4" />
            </div>
        </div>

        <!-- Middle Section: Value & Comparison Badge -->
        <div class="flex items-baseline justify-between gap-2 mb-2.5 flex-wrap">
            <div class="text-2xl font-bold text-gray-900 tracking-tight">
                {{ $value }}
            </div>
            @if($change)
                <div class="inline-flex items-center gap-1 text-[11px] font-semibold px-2 py-0.5 rounded-md border {{ $trendColor }}">
                    @if($trend === 'up')
                        <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"/></svg>
                    @elseif($trend === 'down')
                        <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                    @endif
                    <span>{{ $change }}</span>
                </div>
            @endif
        </div>
    </div>

    <!-- Bottom Section: Supporting Info -->
    @if($periodText)
        <div class="text-[11px] text-gray-500 leading-relaxed pt-2 border-t border-gray-100">
            {{ $periodText }}
        </div>
    @endif

    <!-- Tooltip Popup -->
    @if($tooltip)
        <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 hidden group-hover:block z-20 w-48 p-2 bg-gray-900 text-white text-[11px] rounded-lg shadow-xl pointer-events-none text-center">
            {{ $tooltip }}
            <div class="absolute top-full left-1/2 -translate-x-1/2 border-4 border-transparent border-t-gray-900"></div>
        </div>
    @endif
</div>
