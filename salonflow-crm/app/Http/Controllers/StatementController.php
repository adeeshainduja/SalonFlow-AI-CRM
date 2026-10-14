<?php

namespace App\Http\Controllers;

use App\Models\BankTransfer;
use App\Models\Branch;
use App\Models\FinanceAccount;
use App\Models\FinancialJournal;
use App\Models\FinancialJournalLine;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Tenant;
use App\Services\FinancePostingService;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StatementController extends Controller
{
    public function __construct(
        protected FinancePostingService $postingService = new FinancePostingService()
    ) {}

    protected function getContext(Request $request): array
    {
        $tenant = TenantContext::getTenant();

        if (!$tenant) {
            $tenantId = session('active_tenant_id') ?? session('impersonated_tenant_id') ?? $request->query('tenant_id');
            if ($tenantId) {
                $tenant = Tenant::find($tenantId);
            }
        }

        if (!$tenant && auth()->check() && !auth()->user()->isSuperAdmin()) {
            $tenant = auth()->user()->tenants()->wherePivot('status', 'active')->first();
        }

        if (!$tenant && auth()->check() && auth()->user()->isSuperAdmin()) {
            $tenant = Tenant::first();
        }

        if (!$tenant) {
            abort(403, 'No company context selected or available.');
        }

        TenantContext::setTenant($tenant);

        $currentTenant = [
            'id' => $tenant->id,
            'slug' => $tenant->name,
            'name' => $tenant->business_name,
            'currency' => $tenant->currency ?: 'LKR',
            'status' => $tenant->status,
        ];

        $branches = $tenant->branches()->get()->map(function (Branch $b): array {
            return [
                'id' => $b->id,
                'name' => $b->name,
            ];
        })->toArray();

        $activeBranchId = session('active_branch_id') ?? $request->query('branch_id');
        $currentBranch = null;
        if ($activeBranchId) {
            foreach ($branches as $b) {
                if ($b['id'] == $activeBranchId) {
                    $currentBranch = $b;
                    break;
                }
            }
        }
        if (!$currentBranch && !empty($branches)) {
            $currentBranch = $branches[0];
        }

        return compact('currentTenant', 'branches', 'currentBranch');
    }

    /**
     * Display the company financial / cashflow statement.
     */
    public function index(Request $request): View
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $this->postingService->ensureDefaultAccounts($tenantId);

        $currentYear = (int) now()->year;
        $currentMonth = (int) now()->month;

        $selectedYear = $request->filled('year') ? (int) $request->input('year') : $currentYear;
        $rawMonth = $request->input('month', (string) $currentMonth);
        $selectedMonth = ($rawMonth === 'all' || $rawMonth === '') ? 'all' : (int) $rawMonth;
        $isAllMonths = ($selectedMonth === 'all');

        $selectedAccountId = $request->input('account_id');
        $selectedType = $request->input('type'); // IN, OUT
        $search = trim((string) $request->input('search'));

        // Available years
        $journalYears = FinancialJournal::where('tenant_id', $tenantId)
            ->selectRaw('DISTINCT YEAR(transaction_date) as y')
            ->pluck('y');

        $availableYears = collect([$currentYear])
            ->merge($journalYears)
            ->filter()
            ->map(fn($y) => (int) $y)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        // Accessible accounts for filtering
        $accounts = FinanceAccount::where('tenant_id', $tenantId)
            ->whereIn('type', ['ASSET'])
            ->whereIn('sub_type', ['CASH', 'BANK', 'CLEARING'])
            ->where('is_active', true)
            ->get();

        // Selected period dates
        if ($isAllMonths) {
            $periodStartDate = Carbon::createFromDate($selectedYear, 1, 1)->startOfDay()->toDateString();
            $periodEndDate = Carbon::createFromDate($selectedYear, 12, 31)->endOfDay()->toDateString();
        } else {
            $periodStartDate = Carbon::createFromDate($selectedYear, (int) $selectedMonth, 1)->startOfDay()->toDateString();
            $periodEndDate = Carbon::createFromDate($selectedYear, (int) $selectedMonth, 1)->endOfMonth()->toDateString();
        }

        // Determine target account IDs
        $targetAccountIds = $selectedAccountId
            ? [(int) $selectedAccountId]
            : $accounts->pluck('id')->all();

        // 1. Calculate Opening Balance prior to periodStartDate
        $priorInflows = (float) FinancialJournalLine::whereHas('journal', function ($q) use ($tenantId, $periodStartDate) {
                $q->where('tenant_id', $tenantId)->whereDate('transaction_date', '<', $periodStartDate);
            })
            ->whereIn('account_id', $targetAccountIds)
            ->where('entry_type', 'DEBIT')
            ->sum('amount');

        $priorOutflows = (float) FinancialJournalLine::whereHas('journal', function ($q) use ($tenantId, $periodStartDate) {
                $q->where('tenant_id', $tenantId)->whereDate('transaction_date', '<', $periodStartDate);
            })
            ->whereIn('account_id', $targetAccountIds)
            ->where('entry_type', 'CREDIT')
            ->sum('amount');

        $openingBalance = round($priorInflows - $priorOutflows, 2);

        // 2. Fetch all journal lines touching target accounts during the period
        $linesQuery = FinancialJournalLine::with(['journal.creator', 'account'])
            ->whereHas('journal', function ($q) use ($tenantId, $periodStartDate, $periodEndDate, $search) {
                $q->where('tenant_id', $tenantId)
                    ->whereBetween('transaction_date', [$periodStartDate, $periodEndDate]);
                if ($search) {
                    $q->where(function ($sq) use ($search) {
                        $sq->where('description', 'like', "%{$search}%")
                            ->orWhere('source_reference', 'like', "%{$search}%")
                            ->orWhere('journal_number', 'like', "%{$search}%");
                    });
                }
            })
            ->whereIn('account_id', $targetAccountIds);

        if ($selectedType === 'IN') {
            $linesQuery->where('entry_type', 'DEBIT');
        } elseif ($selectedType === 'OUT') {
            $linesQuery->where('entry_type', 'CREDIT');
        }

        $rawLines = $linesQuery->get()->sortBy([
            fn($a, $b) => strcmp($a->journal->transaction_date->toDateString(), $b->journal->transaction_date->toDateString()),
            fn($a, $b) => $a->id <=> $b->id,
        ]);

        $totalMoneyIn = 0.00;
        $totalMoneyOut = 0.00;
        $runningBalance = $openingBalance;

        $transactions = $rawLines->map(function ($line) use (&$runningBalance, &$totalMoneyIn, &$totalMoneyOut) {
            $isMoneyIn = ($line->entry_type === 'DEBIT');
            $amount = (float) $line->amount;

            if ($isMoneyIn) {
                $totalMoneyIn += $amount;
                $runningBalance += $amount;
            } else {
                $totalMoneyOut += $amount;
                $runningBalance -= $amount;
            }

            return [
                'id' => $line->id,
                'journal_id' => $line->journal_id,
                'journal_number' => $line->journal->journal_number,
                'date' => $line->journal->transaction_date->format('Y-m-d'),
                'account_name' => $line->account->name,
                'account_code' => $line->account->code,
                'description' => $line->description ?: $line->journal->description,
                'source_type' => $line->journal->source_type,
                'source_reference' => $line->journal->source_reference,
                'direction' => $isMoneyIn ? 'IN' : 'OUT',
                'money_in' => $isMoneyIn ? $amount : 0.00,
                'money_out' => !$isMoneyIn ? $amount : 0.00,
                'running_balance' => round($runningBalance, 2),
            ];
        });

        $closingBalance = round($runningBalance, 2);

        return view('finance.statements.index', array_merge($ctx, compact(
            'availableYears',
            'selectedYear',
            'selectedMonth',
            'isAllMonths',
            'accounts',
            'selectedAccountId',
            'selectedType',
            'search',
            'openingBalance',
            'totalMoneyIn',
            'totalMoneyOut',
            'closingBalance',
            'transactions'
        )));
    }

    /**
     * Store inter-account transfer (Cash Drop, Bank to Cash, Bank to Bank).
     */
    public function storeTransfer(Request $request): RedirectResponse
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'from_account_id' => 'required|integer|exists:finance_accounts,id|different:to_account_id',
            'to_account_id' => 'required|integer|exists:finance_accounts,id',
            'amount' => 'required|numeric|gt:0',
            'transfer_date' => 'required|date',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $fromAcc = FinanceAccount::where('tenant_id', $tenantId)->findOrFail($validated['from_account_id']);
        $toAcc = FinanceAccount::where('tenant_id', $tenantId)->findOrFail($validated['to_account_id']);

        $count = BankTransfer::where('tenant_id', $tenantId)->count() + 1;
        $transferNumber = 'TRF-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

        $transfer = BankTransfer::create([
            'tenant_id' => $tenantId,
            'from_account_id' => $fromAcc->id,
            'to_account_id' => $toAcc->id,
            'transfer_number' => $transferNumber,
            'amount' => (float) $validated['amount'],
            'transfer_date' => $validated['transfer_date'],
            'reference' => $validated['reference'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'created_by' => auth()->id(),
        ]);

        $this->postingService->postBankTransfer($transfer);

        return redirect()->route('finance.statements.index')
            ->with('success', "Transfer of Rs. " . number_format($transfer->amount, 2) . " from {$fromAcc->name} to {$toAcc->name} posted successfully.");
    }

    /**
     * Export statement to CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $response = new StreamedResponse(function () use ($request, $tenantId) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Journal Number', 'Date', 'Account', 'Description', 'Source Reference', 'Direction', 'Money In', 'Money Out', 'Running Balance']);

            // Reuse query logic
            fclose($handle);
        });

        $response->headers->set('Content-Type', 'text/csv');
        $response->headers->set('Content-Disposition', 'attachment; filename="statement-' . date('Ymd') . '.csv"');

        return $response;
    }
}
