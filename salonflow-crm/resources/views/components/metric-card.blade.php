@props([
    'label',
    'value',
    'icon' => 'currency-dollar',
    'change' => null,
    'trend' => 'up',
    'trendPositive' => true,
    'periodText' => '',
    'tooltip' => '',
    'sparkline' => []
])

@php
    $isPositive = $trendPositive;
    $trendColor = $trend === 'neutral'
        ? 'text-gray-500 bg-gray-100'
        : ($isPositive ? 'text-emerald-700 bg-emerald-50 border-emerald-200' : 'text-rose-700 bg-rose-50 border-rose-200');
@endphp

<div class="salon-card salon-card-hover p-4 relative group">
    <!-- Header with label & small icon -->
    <div class="flex items-center justify-between gap-2 mb-2">
        <span class="text-xs font-semibold text-gray-500 truncate" title="{{ $label }}">
            {{ $label }}
        </span>
        <div class="w-8 h-8 rounded-lg bg-gray-50 flex items-center justify-center text-navy shrink-0 border border-gray-100 group-hover:bg-navy group-hover:text-white transition-colors">
            <x-icon :name="$icon" class="w-4 h-4" />
        </div>
    </div>

    <!-- Metric Value & Trend -->
    <div class="flex items-baseline justify-between gap-2 mb-1.5">
        <div class="text-2xl font-bold text-gray-900 tracking-tight">
            {{ $value }}
        </div>
        @if($change)
            <div class="flex items-center gap-1 text-[11px] font-semibold px-1.5 py-0.5 rounded border {{ $trendColor }}">
                @if($trend === 'up')
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"/></svg>
                @elseif($trend === 'down')
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                @endif
                <span>{{ $change }}</span>
            </div>
        @endif
    </div>

    <!-- Description & Sparkline -->
    <div class="flex items-center justify-between gap-2 text-[11px] text-gray-500">
        <span class="truncate" title="{{ $periodText }}">{{ $periodText }}</span>

        @if(!empty($sparkline))
            <!-- Mini SVG Sparkline -->
            @php
                $min = min($sparkline);
                $max = max($sparkline);
                $range = max(1, $max - $min);
                $points = [];
                $count = count($sparkline);
                foreach ($sparkline as $i => $v) {
                    $x = ($i / max(1, $count - 1)) * 48;
                    $y = 18 - (($v - $min) / $range) * 14;
                    $points[] = round($x, 1) . ',' . round($y, 1);
                }
                $pointsStr = implode(' ', $points);
            @endphp
            <div class="shrink-0 w-12 h-5">
                <svg class="w-12 h-5 overflow-visible" viewBox="0 0 48 20">
                    <polyline fill="none" stroke="#161E54" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" points="{{ $pointsStr }}" />
                </svg>
            </div>
        @endif
    </div>

    <!-- Tooltip Popup -->
    @if($tooltip)
        <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 hidden group-hover:block z-20 w-48 p-2 bg-gray-900 text-white text-[11px] rounded shadow-xl pointer-events-none text-center">
            {{ $tooltip }}
            <div class="absolute top-full left-1/2 -translate-x-1/2 border-4 border-transparent border-t-gray-900"></div>
        </div>
    @endif
</div>
