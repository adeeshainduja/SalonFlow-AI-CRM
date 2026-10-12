<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Export Audit Reports & Data</x-slot>

    <x-page-header title="Export Data & Fiscal Reports" subtitle="Generate compliance audits, accounting ledgers, and raw data dumps in CSV or PDF format">
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Left 5 Cols: Export Configuration Form -->
        <div class="lg:col-span-5 salon-card p-5 space-y-4">
            <h3 class="text-sm font-bold text-gray-900 tracking-tight">Configure Custom Export</h3>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Select Dataset</label>
                <select id="export-dataset-select" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white font-medium">
                    <option value="sales">Itemized Sales & Payments Ledger</option>
                    <option value="appointments">Complete Appointments & Utilization</option>
                    <option value="payroll">Staff Payroll & Commissions Breakdown</option>
                    <option value="inventory">Inventory Stock Valuation & Log</option>
                    <option value="customers">Customer Master Directory & VIP Points</option>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Date Range Start</label>
                    <input type="date" value="{{ date('Y-m-01') }}" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Date Range End</label>
                    <input type="date" value="{{ date('Y-m-d') }}" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Export File Format</label>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <label class="p-2.5 rounded-lg border-2 border-navy bg-indigo-50/50 text-navy font-bold flex items-center justify-center gap-2 cursor-pointer">
                        <input type="radio" name="export_format" value="csv" checked class="text-navy">
                        <span>CSV Spreadsheet</span>
                    </label>
                    <label class="p-2.5 rounded-lg border border-gray-200 hover:bg-gray-50 text-gray-700 font-medium flex items-center justify-center gap-2 cursor-pointer">
                        <input type="radio" name="export_format" value="pdf" class="text-navy">
                        <span>PDF Fiscal Report</span>
                    </label>
                </div>
            </div>

            <button type="button" onclick="triggerReportExport()" class="w-full btn-primary text-xs justify-center py-2.5 shadow-sm">
                <x-icon name="download" class="w-4 h-4" /> Download Export File
            </button>
        </div>

        <!-- Right 7 Cols: Pre-configured Standard Reports List -->
        <div class="lg:col-span-7 salon-card p-5 space-y-4">
            <h3 class="text-sm font-bold text-gray-900 tracking-tight">Available Audit Reports</h3>

            <div class="space-y-3">
                @foreach($availableReports as $rep)
                    <div class="p-3.5 rounded-lg border border-gray-200 bg-gray-50/60 hover:bg-gray-50 flex items-center justify-between gap-3 text-xs">
                        <div>
                            <h4 class="font-bold text-gray-900">{{ $rep['name'] }}</h4>
                            <p class="text-gray-500 text-[11px] mt-0.5">{{ $rep['desc'] }}</p>
                            <span class="inline-block mt-1 font-mono text-[10px] text-gray-400">Formats: {{ $rep['format'] }}</span>
                        </div>
                        <button type="button" onclick="downloadQuickReportDemo('{{ $rep['name'] }}')" class="btn-secondary text-[11px] px-3 py-1.5 shrink-0">
                            Download ↓
                        </button>
                    </div>
                @endforeach
            </div>
        </div>

    </div>

    <!-- Hidden Mock Table for CSV Export -->
    <table id="mock-export-table" class="hidden">
        <tr><th>ID</th><th>Date</th><th>Entity</th><th>Amount</th><th>Status</th></tr>
        <tr><td>INV-001</td><td>2026-10-12</td><td>Signature Balayage</td><td>$245.00</td><td>Paid</td></tr>
        <tr><td>INV-002</td><td>2026-10-12</td><td>Hydra-Radiance Facial</td><td>$165.00</td><td>Paid</td></tr>
        <tr><td>INV-003</td><td>2026-10-12</td><td>Deluxe Gel Manicure</td><td>$65.00</td><td>Paid</td></tr>
        <tr><td>EXP-001</td><td>2026-10-10</td><td>Color Bar Re-stock</td><td>$640.00</td><td>Approved</td></tr>
    </table>

    @push('scripts')
    <script>
        function triggerReportExport() {
            const dataset = document.getElementById('export-dataset-select').value;
            window.exportTableToCSV('mock-export-table', `${dataset}-export-${Date.now()}.csv`);
        }

        function downloadQuickReportDemo(name) {
            const filename = name.toLowerCase().replace(/[^a-z0-9]/g, '_') + '.csv';
            window.exportTableToCSV('mock-export-table', filename);
        }
    </script>
    @endpush
</x-layouts.app>
