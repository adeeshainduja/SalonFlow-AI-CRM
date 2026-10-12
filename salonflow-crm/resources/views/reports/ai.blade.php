<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">AI Telephony & Intelligence Reports</x-slot>

    <x-page-header title="AI Operational Analytics & Call Metrics" subtitle="Quantify customer conversion rates, call deflection, labor cost savings, and speech synthesis efficiency">
        <x-slot name="actions">
            <a href="{{ route('reports.export') }}" class="btn-primary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export AI Audit CSV
            </a>
        </x-slot>
    </x-page-header>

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
        <p class="text-xs text-gray-500 mb-4">Total calls vs bookings autonomously confirmed by AI Receptionist</p>
        <div class="h-64 w-full relative">
            <canvas id="ai-telephony-chart"></canvas>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const canvas = document.getElementById('ai-telephony-chart');
            if (canvas && window.Chart) {
                new window.Chart(canvas, {
                    type: 'line',
                    data: {
                        labels: ['08:00 AM', '10:00 AM', '12:00 PM', '02:00 PM', '04:00 PM', '06:00 PM', '08:00 PM'],
                        datasets: [
                            {
                                label: 'Total Inbound Calls',
                                data: [6, 18, 14, 16, 22, 12, 8],
                                borderColor: '#161E54',
                                backgroundColor: 'rgba(22, 30, 84, 0.08)',
                                fill: true,
                                tension: 0.35,
                                borderWidth: 2
                            },
                            {
                                label: 'Appointments Autonomously Booked',
                                data: [4, 12, 9, 11, 15, 8, 5],
                                borderColor: '#10B981',
                                backgroundColor: 'transparent',
                                tension: 0.35,
                                borderWidth: 2
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
            }
        });
    </script>
    @endpush
</x-layouts.app>
