<x-layouts.booking>
    <x-slot name="title">Feedback Received</x-slot>

    <div class="max-w-md mx-auto text-center py-12 px-4 space-y-4">
        <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-700 mx-auto flex items-center justify-center font-bold text-2xl shadow-xs">
            ✓
        </div>
        <h3 class="text-xl font-bold text-gray-900">Thank You for Your Review!</h3>
        <p class="text-xs text-gray-500 leading-relaxed">
            Your verified feedback has been shared with {{ $tenant->business_name ?? 'our salon' }} management and specialists. We truly appreciate your time and look forward to welcoming you back!
        </p>
        <div class="pt-4">
            <a href="{{ route('booking.index') }}" class="btn-primary text-xs px-6 py-2.5 inline-flex justify-center" style="background-color: #0B1849;">
                Back to Appointments
            </a>
        </div>
    </div>
</x-layouts.booking>
