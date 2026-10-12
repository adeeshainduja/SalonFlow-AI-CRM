@props(['title', 'subtitle' => null, 'breadcrumbs' => []])

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        @if(!empty($breadcrumbs))
            <nav class="flex items-center gap-1.5 text-xs text-gray-500 mb-1">
                <a href="{{ route('dashboard') }}" class="hover:text-gray-900 transition-colors">Home</a>
                @foreach($breadcrumbs as $label => $link)
                    <span>/</span>
                    @if($link)
                        <a href="{{ $link }}" class="hover:text-gray-900 transition-colors">{{ $label }}</a>
                    @else
                        <span class="text-gray-700 font-medium">{{ $label }}</span>
                    @endif
                @endforeach
            </nav>
        @endif
        <h1 class="text-xl sm:text-2xl font-bold text-gray-900 tracking-tight flex items-center gap-2">
            {{ $title }}
        </h1>
        @if($subtitle)
            <p class="text-xs sm:text-sm text-gray-500 mt-0.5">{{ $subtitle }}</p>
        @endif
    </div>

    @if(isset($actions))
        <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
            {{ $actions }}
        </div>
    @endif
</div>
