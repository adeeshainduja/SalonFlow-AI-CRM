@props([
    'title' => 'No records found',
    'description' => 'There is no data matching your current filter criteria.',
    'icon' => 'calendar',
    'actionText' => null,
    'actionClick' => null
])

<div class="text-center py-12 px-4">
    <div class="w-12 h-12 rounded-full bg-gray-100 text-gray-400 mx-auto flex items-center justify-center mb-3">
        <x-icon :name="$icon" class="w-6 h-6" />
    </div>
    <h3 class="text-sm font-semibold text-gray-900">{{ $title }}</h3>
    <p class="text-xs text-gray-500 max-w-sm mx-auto mt-1">{{ $description }}</p>
    @if($actionText && $actionClick)
        <button type="button" onclick="{{ $actionClick }}" class="mt-4 btn-primary text-xs">
            {{ $actionText }}
        </button>
    @endif
</div>
