<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Executive Business Analytics</x-slot>

    <x-page-header title="Executive Business Reports" subtitle="Multi-dimensional sales revenue, service velocity, customer retention, and staff productivity reports">
        <x-slot name="actions">
            <a href="{{ route('reports.export') }}" class="btn-primary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export Full Audit
            </a>
        </x-slot>
    </x-page-header>

    <!-- Top Business Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3 mb-6">
        <div class="salon-card p-4">
            <span class="text-[11px] font-semibold text-gray-500">Gross Monthly Revenue</span>
            <div class="text-xl font-bold text-gray-900 font-mono mt-1">{{ $summary['gross_revenue'] }}</div>
        </div>
        <div class="salon-card p-4">
            <span class="text-[11px] font-semibold text-gray-500">Net Operating Profit</span>
            <div class="text-xl font-bold text-emerald-700 font-mono mt-1">{{ $summary['net_profit'] }}</div>
        </div>
        <div class="salon-card p-4">
            <span class="text-[11px] font-semibold text-gray-500">Completed Bookings</span>
            <div class="text-xl font-bold text-navy font-mono mt-1">{{ $summary['completed_appointments'] }}</div>
        </div>
        <div class="salon-card p-4">
            <span class="text-[11px] font-semibold text-gray-500">Client Retention</span>
            <div class="text-xl font-bold text-indigo-700 font-mono mt-1">{{ $summary['client_retention_rate'] }}</div>
        </div>
        <div class="salon-card p-4">
            <span class="text-[11px] font-semibold text-gray-500">Average Ticket</span>
            <div class="text-xl font-bold text-gray-900 font-mono mt-1">{{ $summary['average_ticket_value'] }}</div>
        </div>
        <div class="salon-card p-4">
            <span class="text-[11px] font-semibold text-gray-500">Retail-to-Service</span>
            <div class="text-xl font-bold text-amber-700 font-mono mt-1">{{ $summary['retail_to_service_ratio'] }}</div>
        </div>
    </div>

    <!-- Monthly Velocity Chart -->
    <div class="salon-card p-5 mb-6">
        <h3 class="text-sm font-bold text-gray-900 tracking-tight mb-2">Quarterly Revenue & Appointment Growth</h3>
        <p class="text-xs text-gray-500 mb-4">Historical progression over the last 6 months</p>
        <div class="h-64 w-full relative">
            <canvas id="business-report-chart"></canvas>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const canvas = document.getElementById('business-report-chart');
            if (canvas && window.Chart) {
                new window.Chart(canvas, {
                    type: 'bar',
                    data: {
                        labels: ['May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct (Current)'],
                        datasets: [
                            {
                                label: 'Monthly Net Revenue ($)',
                                data: [88400, 96200, 112000, 124500, 138000, 142500],
                                backgroundColor: '#161E54',
                                borderRadius: 6
                            },
                            {
                                label: 'Operating Costs ($)',
                                data: [34000, 36000, 42000, 46000, 48000, 48300],
                                backgroundColor: '#94A3B8',
                                borderRadius: 6
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { callback: v => '$' + v.toLocaleString() }
                            }
                        }
                    }
                });
            }
        });
    </script>
    @endpush
</x-layouts.app>
