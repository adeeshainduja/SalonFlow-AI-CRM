<x-layouts.booking>
    <x-slot name="title">Review Invitation Notice</x-slot>

    <div class="max-w-md mx-auto text-center py-12 px-4 space-y-4">
        <div class="w-16 h-16 rounded-full bg-amber-100 text-amber-700 mx-auto flex items-center justify-center font-bold text-2xl shadow-xs">
            !
        </div>
        <h3 class="text-lg font-bold text-gray-900">Review Invitation Expired or Invalid</h3>
        <p class="text-xs text-gray-500 leading-relaxed">
            {{ $message ?? 'This feedback invitation link has expired or has already been used to submit a review for this visit.' }}
        </p>
        <div class="pt-4">
            <a href="{{ route('booking.index') }}" class="btn-primary text-xs px-5 py-2.5 inline-flex justify-center">
                Return to Salon Portal
            </a>
        </div>
    </div>
</x-layouts.booking>
