@props([
    'title',
    'subtitle' => null,
    'chartId' => 'chart-' . uniqid(),
    'height' => 'h-72',
    'showPeriodToggle' => true
])

<div class="salon-card p-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
        <div>
            <h3 class="text-sm font-bold text-gray-900 tracking-tight">{{ $title }}</h3>
            @if($subtitle)
                <p class="text-xs text-gray-500 mt-0.5">{{ $subtitle }}</p>
            @endif
        </div>

        @if($showPeriodToggle)
            <div class="inline-flex items-center p-0.5 rounded-lg bg-gray-100 border border-gray-200 text-xs">
                <button type="button" class="chart-filter-btn px-2.5 py-1 rounded-md font-semibold text-gray-700 bg-white shadow-2xs" data-period="daily">Daily</button>
                <button type="button" class="chart-filter-btn px-2.5 py-1 rounded-md text-gray-500 hover:text-gray-900" data-period="weekly">Weekly</button>
                <button type="button" class="chart-filter-btn px-2.5 py-1 rounded-md text-gray-500 hover:text-gray-900" data-period="monthly">Monthly</button>
            </div>
        @endif
    </div>

    <div class="relative w-full {{ $height }}">
        <canvas id="{{ $chartId }}"></canvas>
    </div>
</div>
