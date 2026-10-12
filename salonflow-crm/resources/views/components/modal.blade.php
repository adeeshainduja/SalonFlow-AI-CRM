@props([
    'id',
    'title',
    'maxWidth' => 'max-w-lg',
    'subtitle' => null
])

<div id="{{ $id }}" data-modal-container class="fixed inset-0 z-50 overflow-y-auto hidden animate-fade-in" aria-labelledby="{{ $id }}-title" role="dialog" aria-modal="true">
    <!-- Backdrop -->
    <div class="fixed inset-0 bg-black/50 backdrop-blur-xs transition-opacity" onclick="window.closeModal('{{ $id }}')"></div>

    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
        <!-- Modal Card -->
        <div class="relative transform overflow-hidden rounded-xl bg-white text-left shadow-2xl transition-all sm:my-8 w-full {{ $maxWidth }} border border-gray-200">

            <!-- Modal Header -->
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 bg-gray-50/50">
                <div>
                    <h3 class="text-base font-bold text-gray-900" id="{{ $id }}-title">
                        {{ $title }}
                    </h3>
                    @if($subtitle)
                        <p class="text-xs text-gray-500 mt-0.5">{{ $subtitle }}</p>
                    @endif
                </div>
                <button type="button"
                        onclick="window.closeModal('{{ $id }}')"
                        class="text-gray-400 hover:text-gray-600 rounded-lg p-1 hover:bg-gray-100 transition-colors">
                    <x-icon name="x" class="w-5 h-5" />
                </button>
            </div>

            <!-- Modal Body -->
            <div class="px-6 py-4 max-h-[75vh] overflow-y-auto text-sm text-gray-700">
                {{ $slot }}
            </div>

            <!-- Modal Footer -->
            @if(isset($footer))
                <div class="flex items-center justify-end gap-3 px-6 py-3 border-t border-gray-200 bg-gray-50">
                    {{ $footer }}
                </div>
            @endif
        </div>
    </div>
</div>
