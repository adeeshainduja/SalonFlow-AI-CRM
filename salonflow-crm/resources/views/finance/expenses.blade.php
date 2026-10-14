<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Operating Expenses & Bills</x-slot>

    <x-page-header title="Expenses & Operational Overhead" subtitle="Track inventory purchases, salon supplies, utilities, commercial rent, and staff expense reimbursements for {{ $currentTenant['name'] }}">
        <x-slot name="actions">
            <button type="button" onclick="window.exportTableToCSV('expenses-table', 'expenses.csv')" class="btn-secondary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export Expenses
            </button>
            <button type="button" onclick="window.openModal('modal-add-expense-full')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Record Expense / Bill
            </button>
        </x-slot>
    </x-page-header>

    @if(session('success'))
        <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-lg flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span>✓</span>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800">✕</button>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-lg flex items-center justify-between">
            <span>{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800">✕</button>
        </div>
    @endif

    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table id="expenses-table" class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Expense Item / Description</th>
                        <th class="px-5 py-3.5">Category</th>
                        <th class="px-5 py-3.5">Branch</th>
                        <th class="px-5 py-3.5">Method</th>
                        <th class="px-5 py-3.5">Date</th>
                        <th class="px-5 py-3.5 text-right">Tax (VAT)</th>
                        <th class="px-5 py-3.5 text-right font-mono">Amount</th>
                        <th class="px-5 py-3.5 text-center">Status</th>
                        <th class="px-5 py-3.5 text-center">Receipt</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($expenses as $e)
                        @php
                            $rawStatus = strtolower($e['raw_status'] ?? 'approved');
                            $statusBadge = match($rawStatus) {
                                'paid' => 'bg-emerald-50 text-emerald-800 border-emerald-300',
                                'unpaid' => 'bg-rose-50 text-rose-800 border-rose-300',
                                'approved' => 'bg-blue-50 text-blue-800 border-blue-300',
                                'submitted' => 'bg-amber-50 text-amber-800 border-amber-300',
                                'rejected' => 'bg-red-50 text-red-800 border-red-300',
                                default => 'bg-gray-100 text-gray-700 border-gray-300',
                            };
                        @endphp
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 font-bold text-gray-900">
                                {{ $e['title'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="bg-gray-100 text-gray-700 px-2 py-0.5 rounded font-medium text-[11px] border border-gray-200">
                                    {{ $e['category'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-500 text-[11px]">
                                {{ $e['branch'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-600">
                                {{ $e['payment_method'] ?? 'Cash' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500 text-[11px]">
                                {{ $e['date'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right font-mono text-[11px] text-gray-500">
                                @if(!empty($e['vat_amount']) && $e['vat_amount'] > 0)
                                    Rs. {{ number_format($e['vat_amount'], 2) }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-rose-700 font-mono text-xs text-right">
                                Rs. {{ number_format($e['amount'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $statusBadge }}">
                                    {{ strtoupper($rawStatus) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-center">
                                @if(!empty($e['receipt']))
                                    <a href="{{ route('finance.expenses.receipt', $e['id']) }}" target="_blank" class="text-navy font-semibold hover:underline text-[11px]">
                                        📎 View File
                                    </a>
                                @else
                                    <span class="text-gray-400 text-[10px]">No attachment</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1">
                                @if($rawStatus === 'unpaid')
                                    <button type="button" onclick="openPayExpenseModal({{ $e['id'] }}, '{{ addslashes($e['title']) }}', {{ $e['amount'] }})" class="btn-primary text-[10px] py-1 px-2.5 bg-emerald-600 hover:bg-emerald-700">
                                        Pay Bill
                                    </button>
                                @elseif($rawStatus === 'submitted')
                                    <form method="POST" action="{{ route('finance.expenses.status', $e['id']) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="status" value="approved">
                                        <button type="submit" class="btn-primary text-[10px] px-2 py-0.5 bg-blue-600 hover:bg-blue-700 text-white">
                                            Approve
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[10px] text-gray-400 font-mono">Settled ✓</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-8 text-gray-400">
                                No operational expenses recorded for this company. Click "Record Expense" to add entries.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL: ADD OPERATING EXPENSE WITH VAT & PAYMENT TIMING -->
    <x-modal id="modal-add-expense-full" title="Record Operating Expense / Bill" maxWidth="max-w-lg" subtitle="Log salon supply invoices, utility bills, maintenance charges, and receipt attachments">
        <form action="{{ route('finance.expenses.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Expense Title / Description <span class="text-rose-500">*</span></label>
                <input type="text" name="description" placeholder="e.g. CEB Electricity Bill - November, Organic Shampoo 12L" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Base Amount (Rs.) <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.01" min="0.01" id="exp-base-amount" name="amount" placeholder="18500.00" oninput="calculateExpenseTotal()" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono font-bold" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Expense Date <span class="text-rose-500">*</span></label>
                    <input type="date" name="expense_date" value="{{ date('Y-m-d') }}" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
            </div>

            <!-- Tax Section (VAT calculation from projectBill) -->
            <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg space-y-2">
                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 cursor-pointer text-xs font-medium text-gray-700">
                        <input type="checkbox" name="vat_enabled" id="exp-vat-toggle" value="1" onchange="toggleExpenseVat(this)" class="rounded border-gray-300 text-navy">
                        <span>Includes Input VAT (Recoverable Tax)</span>
                    </label>
                </div>

                <div id="exp-vat-fields" class="hidden grid grid-cols-2 gap-3 pt-2 border-t border-gray-200/60">
                    <div>
                        <label class="block text-[11px] text-gray-500 mb-1">VAT Rate (%)</label>
                        <input type="number" step="0.01" min="0" max="100" name="vat_percentage" id="exp-vat-rate" value="18" oninput="calculateExpenseTotal()" class="input-field text-xs w-full font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] text-gray-500 mb-1">VAT Amount (Rs.)</label>
                        <input type="text" id="exp-vat-amount-display" readonly class="input-field text-xs w-full bg-gray-100 font-mono text-gray-700" value="0.00">
                    </div>
                </div>

                <div class="flex items-center justify-between pt-1 border-t border-gray-200/60 font-semibold text-xs text-gray-900">
                    <span>Total Expense Amount:</span>
                    <span id="exp-total-display" class="font-mono text-rose-700 font-bold text-sm">Rs. 0.00</span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Expense Category</label>
                    <select name="category_id" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Branch</label>
                    <select name="branch_id" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                        @foreach($branches as $b)
                            <option value="{{ $b['id'] }}" {{ ($currentBranch['id'] ?? null) == $b['id'] ? 'selected' : '' }}>{{ $b['name'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Payment Timing (Paid Now vs Unpaid Bill) -->
            <div class="p-2.5 bg-indigo-50/50 border border-indigo-200/70 rounded-lg space-y-2">
                <label class="block text-xs font-semibold text-indigo-950">Payment Settlement Timing</label>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <label class="flex items-center gap-2 p-2 border border-gray-200 bg-white rounded-lg cursor-pointer">
                        <input type="radio" name="payment_timing" value="PAID" checked onchange="togglePaymentTiming(this.value)">
                        <span class="font-medium text-gray-800">Paid Now (Disburse Cash/Bank)</span>
                    </label>
                    <label class="flex items-center gap-2 p-2 border border-gray-200 bg-white rounded-lg cursor-pointer">
                        <input type="radio" name="payment_timing" value="UNPAID" onchange="togglePaymentTiming(this.value)">
                        <span class="font-medium text-rose-700">Unpaid Bill (Accrue Payable)</span>
                    </label>
                </div>

                <div id="payment-method-container" class="grid grid-cols-2 gap-2 pt-1">
                    <div>
                        <label class="block text-[11px] text-gray-600 mb-1">Payment Method</label>
                        <select name="payment_method" class="w-full text-xs border border-gray-300 rounded-lg p-1.5 bg-white font-mono">
                            <option value="Cash">Cash</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="Card">Company Card</option>
                            <option value="Cheque">Cheque</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] text-gray-600 mb-1">Reference / Slip #</label>
                        <input type="text" name="reference" placeholder="e.g. SLIP-102" class="w-full text-xs border border-gray-300 rounded-lg p-1.5">
                    </div>
                </div>

                <div id="due-date-container" class="hidden">
                    <label class="block text-[11px] text-gray-600 mb-1">Bill Due Date</label>
                    <input type="date" name="due_date" value="{{ date('Y-m-d', strtotime('+14 days')) }}" class="w-full text-xs border border-gray-300 rounded-lg p-1.5">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Receipt / Invoice Document Attachment</label>
                <input type="file" name="receipt" accept="image/jpeg,image/png,image/jpg,application/pdf" class="w-full text-xs border border-gray-300 rounded-lg p-1.5 file:mr-2 file:py-1 file:px-2.5 file:rounded file:border-0 file:text-xs file:bg-gray-100 file:text-gray-700">
                <p class="text-[10px] text-gray-400 mt-0.5">PDF or image format up to 5 MB. Stored in company private storage.</p>
            </div>

            <div class="pt-3 border-t border-gray-200 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('modal-add-expense-full')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Record Expense</button>
            </div>
        </form>
    </x-modal>

    <!-- Pay Unpaid Expense Bill Modal -->
    <x-modal id="modal-pay-expense" title="Pay Unpaid Expense Bill" maxWidth="max-w-md" subtitle="Record outgoing payment for this operational bill">
        <form id="pay-expense-form" method="POST" action="" class="space-y-4">
            @csrf
            <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg space-y-1">
                <div class="text-xs text-gray-500 font-medium">Paying Expense Bill:</div>
                <div id="modal-expense-title" class="font-bold text-gray-900 text-sm"></div>
                <div class="flex items-center justify-between text-xs pt-1 border-t border-gray-200/60">
                    <span class="text-gray-500">Bill Amount:</span>
                    <span id="modal-expense-amount" class="font-mono font-bold text-rose-700"></span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Pay From Account *</label>
                    <select name="finance_account_id" required class="input-field text-xs w-full">
                        <option value="">Default Cash Drawer</option>
                        @foreach($accounts ?? [] as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }} (Rs. {{ number_format($acc->current_balance, 2) }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Payment Method *</label>
                    <select name="payment_method" required class="input-field text-xs w-full">
                        <option value="Cash">Cash</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="Card">Company Card</option>
                        <option value="Cheque">Cheque</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Payment Date *</label>
                <input type="date" name="payment_date" required value="{{ date('Y-m-d') }}" class="input-field text-xs w-full">
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="window.closeModal('modal-pay-expense')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Confirm Payment</button>
            </div>
        </form>
    </x-modal>

    <script>
        function toggleExpenseVat(checkbox) {
            const fields = document.getElementById('exp-vat-fields');
            if (checkbox.checked) {
                fields.classList.remove('hidden');
            } else {
                fields.classList.add('hidden');
            }
            calculateExpenseTotal();
        }

        function calculateExpenseTotal() {
            const base = parseFloat(document.getElementById('exp-base-amount').value) || 0;
            const vatEnabled = document.getElementById('exp-vat-toggle').checked;
            let vatRate = 0;
            if (vatEnabled) {
                vatRate = parseFloat(document.getElementById('exp-vat-rate').value) || 0;
            }
            const vatAmount = vatEnabled ? Math.round((base * (vatRate / 100)) * 100) / 100 : 0;
            const total = Math.round((base + vatAmount) * 100) / 100;

            document.getElementById('exp-vat-amount-display').value = vatAmount.toFixed(2);
            document.getElementById('exp-total-display').innerText = 'Rs. ' + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function togglePaymentTiming(timing) {
            const methodCont = document.getElementById('payment-method-container');
            const dueDateCont = document.getElementById('due-date-container');
            if (timing === 'PAID') {
                methodCont.classList.remove('hidden');
                dueDateCont.classList.add('hidden');
            } else {
                methodCont.classList.add('hidden');
                dueDateCont.classList.remove('hidden');
            }
        }

        function openPayExpenseModal(expenseId, title, amount) {
            document.getElementById('pay-expense-form').action = '/finance/expenses/' + expenseId + '/pay';
            document.getElementById('modal-expense-title').innerText = title;
            document.getElementById('modal-expense-amount').innerText = 'Rs. ' + amount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            window.openModal('modal-pay-expense');
        }
    </script>
</x-layouts.app>
