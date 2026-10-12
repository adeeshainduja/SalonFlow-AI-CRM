@props([
    'title',
    'description',
    'icon' => 'plus',
    'link' => '#',
    'onclick' => null
])

<div class="salon-card salon-card-hover p-4 cursor-pointer bg-white group"
     @if($onclick) onclick="{{ $onclick }}" @else onclick="window.location.href='{{ $link }}'" @endif>
    <div class="flex items-center gap-3.5">
        <div class="w-10 h-10 rounded-lg bg-gray-50 flex items-center justify-center text-navy shrink-0 border border-gray-200 group-hover:bg-navy group-hover:text-white transition-colors">
            <x-icon :name="$icon" class="w-5 h-5 transition-transform group-hover:scale-110" />
        </div>
        <div class="flex-1 min-w-0">
            <h4 class="text-sm font-bold text-gray-900 group-hover:text-navy transition-colors truncate">
                {{ $title }}
            </h4>
            <p class="text-xs text-gray-500 truncate mt-0.5">
                {{ $description }}
            </p>
        </div>
        <x-icon name="chevron-right" class="w-4 h-4 text-gray-300 group-hover:text-navy group-hover:translate-x-1 transition-all shrink-0" />
    </div>
</div>
