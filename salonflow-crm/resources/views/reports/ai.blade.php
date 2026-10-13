<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">AI Telephony & Intelligence Reports</x-slot>

    <x-page-header title="AI Operational Analytics & Call Metrics" subtitle="Quantify customer conversion rates, call deflection, labor cost savings, and speech synthesis efficiency">
        <x-slot name="actions">
            <a href="{{ route('reports.export') }}" class="btn-primary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export AI Audit CSV
            </a>
        </x-slot>
    </x-page-header>

    @if(!$hasAiData)
        <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-lg p-4 mb-6 text-xs flex items-center gap-3">
            <x-icon name="information-circle" class="w-5 h-5 text-amber-600 flex-shrink-0" />
            <div>
                <span class="font-bold">Telephony Carrier Not Connected:</span> No genuine AI inbound calls or autonomous bookings recorded. Synthetic mock data has been disabled. Real metrics will populate automatically when AI voice trunk is activated.
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3 mb-6">
        <div class="salon-card p-4">
            <span class="text-[11px] font-semibold text-gray-500">Monthly AI Calls</span>
            <div class="text-xl font-bold text-gray-900 font-mono mt-1">{{ $aiMetrics['total_calls_month'] }}</div>
        </div>
        <div class="salon-card p-4">
            <span class="text-[11px] font-semibold text-gray-500">Autonomous Bookings</span>
            <div class="text-xl font-bold text-indigo-700 font-mono mt-1">{{ $aiMetrics['auto_booked_appointments'] }}</div>
        </div>
        <div class="salon-card p-4">
            <span class="text-[11px] font-semibold text-gray-500">Resolution Rate</span>
            <div class="text-xl font-bold text-emerald-700 font-mono mt-1">{{ $aiMetrics['first_contact_resolution'] }}</div>
        </div>
        <div class="salon-card p-4">
            <span class="text-[11px] font-semibold text-gray-500">Staff Escalation</span>
            <div class="text-xl font-bold text-gray-700 font-mono mt-1">{{ $aiMetrics['human_escalation_rate'] }}</div>
        </div>
        <div class="salon-card p-4">
            <span class="text-[11px] font-semibold text-gray-500">Hours Saved</span>
            <div class="text-xl font-bold text-navy font-mono mt-1">{{ $aiMetrics['estimated_labor_hours_saved'] }}</div>
        </div>
        <div class="salon-card p-4">
            <span class="text-[11px] font-semibold text-gray-500">Client AI CSAT</span>
            <div class="text-xl font-bold text-amber-600 font-mono mt-1">{{ $aiMetrics['client_satisfaction_ai'] }}</div>
        </div>
    </div>

    <!-- AI Call Deflection & Conversion Chart -->
    <div class="salon-card p-5 mb-6">
        <h3 class="text-sm font-bold text-gray-900 tracking-tight mb-2">Hourly Inbound Call Traffic & Autonomous Resolution</h3>
        <p class="text-xs text-gray-500 mb-4">Total calls vs bookings autonomously confirmed by AI Receptionist ({{ $currentTenant->name ?? 'Company' }})</p>
        <div class="h-64 w-full relative">
            <canvas id="ai-telephony-chart"></canvas>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const canvas = document.getElementById('ai-telephony-chart');
            const hourlyLabels = @json($hourlyLabels);
            const hourlyCalls = @json($hourlyCalls);
            const hourlyBookings = @json($hourlyBookings);

            if (canvas && window.Chart) {
                new window.Chart(canvas, {
                    type: 'line',
                    data: {
                        labels: hourlyLabels,
                        datasets: [
                            {
                                label: 'Total Inbound Calls',
                                data: hourlyCalls,
                                borderColor: '#161E54',
                                backgroundColor: 'rgba(22, 30, 84, 0.08)',
                                fill: true,
                                tension: 0.35,
                                borderWidth: 2
                            },
                            {
                                label: 'Appointments Autonomously Booked',
                                data: hourlyBookings,
                                borderColor: '#10B981',
                                backgroundColor: 'transparent',
                                tension: 0.35,
                                borderWidth: 2
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { precision: 0 }
                            }
                        }
                    }
                });
            }
        });
    </script>
    @endpush
</x-layouts.app>
