@props([
    'title',
    'description',
    'icon' => 'plus',
    'link' => '#',
    'onclick' => null
])

<div class="salon-card salon-card-hover p-4 cursor-pointer bg-white group h-full flex flex-col justify-center border border-gray-200 rounded-xl transition-all duration-150"
     role="button"
     tabindex="0"
     @if($onclick) onclick="{{ $onclick }}" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault(); {{ $onclick }};}"
     @else onclick="window.location.href='{{ $link }}'" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault(); window.location.href='{{ $link }}';}"
     @endif>
    <div class="flex items-start gap-3.5">
        <div class="w-10 h-10 rounded-lg bg-gray-50 flex items-center justify-center text-navy shrink-0 border border-gray-200 group-hover:bg-navy group-hover:text-white transition-colors mt-0.5">
            <x-icon :name="$icon" class="w-5 h-5 transition-transform group-hover:scale-110" />
        </div>
        <div class="flex-1 min-w-0">
            <h4 class="text-sm font-bold text-gray-900 group-hover:text-navy transition-colors leading-snug break-words">
                {{ $title }}
            </h4>
            <p class="text-xs text-gray-500 mt-1 leading-relaxed break-words">
                {{ $description }}
            </p>
        </div>
        <x-icon name="chevron-right" class="w-4 h-4 text-gray-300 group-hover:text-navy group-hover:translate-x-0.5 transition-all shrink-0 mt-1 self-start" />
    </div>
</div>
