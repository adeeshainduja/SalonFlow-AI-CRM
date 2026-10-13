<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Operating Expenses & Bills</x-slot>

    <x-page-header title="Expenses & Operational Overhead" subtitle="Track inventory purchases, salon supplies, utilities, commercial rent, and staff expense reimbursements for {{ $currentTenant['name'] }}">
        <x-slot name="actions">
            <button type="button" onclick="window.exportTableToCSV('expenses-table', 'expenses.csv')" class="btn-secondary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export Expenses
            </button>
            <button type="button" onclick="window.openModal('modal-add-expense-full')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Record Expense
            </button>
        </x-slot>
    </x-page-header>

    @if(session('success'))
        <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-lg flex items-center justify-between">
            <span>{{ session('success') }}</span>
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
                        <th class="px-5 py-3.5">Tender Method</th>
                        <th class="px-5 py-3.5">Date</th>
                        <th class="px-5 py-3.5">Amount</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Receipt</th>
                        <th class="px-5 py-3.5 text-right">Approval Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($expenses as $e)
                        @php
                            $rawStatus = $e['raw_status'] ?? 'approved';
                            $statusBadge = match($rawStatus) {
                                'paid' => 'bg-emerald-50 text-emerald-800 border-emerald-300',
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
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-rose-700 font-mono text-xs">
                                ${{ number_format($e['amount'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $statusBadge }}">
                                    {{ $e['status'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if(!empty($e['receipt']))
                                    <a href="{{ Storage::url($e['receipt']) }}" target="_blank" class="text-navy font-semibold hover:underline text-[11px]">
                                        📎 View File
                                    </a>
                                @else
                                    <span class="text-gray-400 text-[10px]">No attachment</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1">
                                @if($rawStatus === 'submitted')
                                    <form method="POST" action="{{ route('finance.expenses.status', $e['id']) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="status" value="approved">
                                        <button type="submit" class="btn-primary text-[10px] px-2 py-0.5 bg-blue-600 hover:bg-blue-700 text-white">
                                            Approve
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('finance.expenses.status', $e['id']) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="status" value="rejected">
                                        <button type="submit" class="btn-secondary text-[10px] px-2 py-0.5 text-red-600 hover:bg-red-50">
                                            Reject
                                        </button>
                                    </form>
                                @elseif($rawStatus === 'approved')
                                    <form method="POST" action="{{ route('finance.expenses.status', $e['id']) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="status" value="paid">
                                        <button type="submit" class="btn-primary text-[10px] px-2 py-0.5 bg-emerald-600 hover:bg-emerald-700 text-white">
                                            Mark Paid ✓
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[10px] text-gray-400 font-mono">Completed</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-8 text-gray-400">
                                No operational expenses recorded for this company. Click "Record Expense" to add entries.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- MODAL: ADD OPERATING EXPENSE WITH RECEIPT UPLOAD        -->
    <!-- ======================================================== -->
    <x-modal id="modal-add-expense-full" title="Record Operating Expense" maxWidth="max-w-lg" subtitle="Log salon supply invoices, utility bills, maintenance charges, and receipt attachments">
        <form action="{{ route('finance.expenses.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Expense Description <span class="text-rose-500">*</span></label>
                <input type="text" name="description" placeholder="e.g. Organic Shampoo Backbar Refill - 12 Litres" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Amount ($) <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" placeholder="185.00" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Expense Date <span class="text-rose-500">*</span></label>
                    <input type="date" name="expense_date" value="{{ date('Y-m-d') }}" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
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
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Payment Method</label>
                    <select name="payment_method" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white font-mono">
                        <option value="Cash">Cash</option>
                        <option value="Credit Card" selected>Company Credit Card</option>
                        <option value="Bank Transfer">Bank Wire Transfer</option>
                        <option value="Petty Cash">Petty Cash Drawer</option>
                    </select>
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
</x-layouts.app>
