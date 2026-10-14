<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\FinanceAccount;
use App\Models\Income;
use App\Models\IncomeCategory;
use App\Models\PaymentMethod;
use App\Models\Tenant;
use App\Services\FinancePostingService;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class IncomeController extends Controller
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
     * Display listing of company incomes.
     */
    public function index(Request $request): View
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $this->postingService->ensureDefaultAccounts($tenantId);
        $this->postingService->ensureDefaultIncomeCategories($tenantId);

        $today = Carbon::today()->toDateString();
        $monthStart = Carbon::now()->startOfMonth()->toDateString();
        $monthEnd = Carbon::now()->endOfMonth()->toDateString();

        $baseQuery = Income::where('tenant_id', $tenantId);

        $stats = [
            'today_total' => (float) (clone $baseQuery)->whereDate('income_date', $today)->sum('total_amount'),
            'today_count' => (int) (clone $baseQuery)->whereDate('income_date', $today)->count(),
            'month_total' => (float) (clone $baseQuery)->whereBetween('income_date', [$monthStart, $monthEnd])->sum('total_amount'),
            'month_count' => (int) (clone $baseQuery)->whereBetween('income_date', [$monthStart, $monthEnd])->count(),
            'grand_total' => (float) (clone $baseQuery)->sum('total_amount'),
            'direct_total' => (float) (clone $baseQuery)->where('source_type', 'DIRECT_INCOME')->sum('total_amount'),
            'pos_total' => (float) (clone $baseQuery)->where('source_type', 'POS_SALE')->sum('total_amount'),
        ];

        $categories = IncomeCategory::where('tenant_id', $tenantId)
            ->where('status', 'ACTIVE')
            ->orderBy('name')
            ->get();

        $paymentMethods = PaymentMethod::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $accounts = FinanceAccount::where('tenant_id', $tenantId)
            ->whereIn('type', ['ASSET'])
            ->whereIn('sub_type', ['CASH', 'BANK', 'CLEARING'])
            ->where('is_active', true)
            ->get();

        $incomes = Income::with(['category', 'branch', 'creator', 'payment'])
            ->where('tenant_id', $tenantId)
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->filled('source_type'), fn ($q) => $q->where('source_type', $request->source_type))
            ->when($request->filled('payment_method'), fn ($q) => $q->where('payment_method', $request->payment_method))
            ->when($request->filled('from_date'), fn ($q) => $q->whereDate('income_date', '>=', $request->from_date))
            ->when($request->filled('to_date'), fn ($q) => $q->whereDate('income_date', '<=', $request->to_date))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = trim($request->search);
                $q->where(function ($sq) use ($term) {
                    $sq->where('title', 'like', "%{$term}%")
                        ->orWhere('reference', 'like', "%{$term}%");
                });
            })
            ->orderByDesc('income_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('finance.incomes.index', array_merge($ctx, compact(
            'stats',
            'categories',
            'paymentMethods',
            'accounts',
            'incomes'
        )));
    }

    /**
     * Store a newly created direct income.
     */
    public function store(Request $request): RedirectResponse
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'category_id' => 'required|integer|exists:income_categories,id',
            'branch_id' => 'nullable|integer|exists:branches,id',
            'title' => 'required|string|max:500',
            'amount' => 'required|numeric|gt:0',
            'vat_enabled' => 'nullable|boolean',
            'vat_percentage' => 'nullable|numeric|min:0|max:100',
            'payment_method' => 'required|string|max:50',
            'reference' => 'nullable|string|max:255',
            'income_date' => 'required|date',
        ]);

        $amount = (float) $validated['amount'];
        $hasVat = $request->boolean('vat_enabled');
        $vatRate = $hasVat ? (float) ($validated['vat_percentage'] ?? 0) : null;
        $vatAmount = $hasVat ? round(($amount * ($vatRate ?: 0)) / 100, 2) : 0.00;
        $totalAmount = round($amount + $vatAmount, 2);

        $income = Income::create([
            'tenant_id' => $tenantId,
            'branch_id' => $validated['branch_id'] ?? ($ctx['currentBranch']['id'] ?? null),
            'category_id' => $validated['category_id'],
            'source_type' => 'DIRECT_INCOME',
            'title' => $validated['title'],
            'amount' => $amount,
            'vat_enabled' => $hasVat,
            'vat_percentage' => $vatRate,
            'vat_amount' => $vatAmount,
            'sscl_enabled' => false,
            'sscl_percentage' => null,
            'sscl_amount' => 0.00,
            'total_amount' => $totalAmount,
            'payment_method' => $validated['payment_method'],
            'reference' => $validated['reference'] ?? null,
            'income_date' => $validated['income_date'],
            'created_by' => auth()->id(),
        ]);

        // Auto-post to central financial journal & create payment record
        $this->postingService->postDirectIncome($income);

        return redirect()->route('finance.incomes.index')
            ->with('success', "Direct income of Rs. " . number_format($totalAmount, 2) . " recorded and posted to finance ledger successfully.");
    }

    /**
     * Delete an income record (with reversal journal).
     */
    public function destroy(Request $request, Income $income): RedirectResponse
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($income->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized access.');
        }

        DB::transaction(function () use ($income, $tenantId) {
            if ($income->payment_id) {
                Payment::where('id', $income->payment_id)->delete();
            }
            FinancialJournal::where('tenant_id', $tenantId)
                ->where('source_reference', 'DIRECT-INCOME-' . $income->id)
                ->delete();
            $income->delete();
        });

        return redirect()->route('finance.incomes.index')
            ->with('success', 'Income record reversed successfully.');
    }

    /**
     * Manage income categories.
     */
    public function categories(Request $request): View
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $this->postingService->ensureDefaultIncomeCategories($tenantId);

        $categories = IncomeCategory::where('tenant_id', $tenantId)
            ->withCount('incomes')
            ->orderBy('name')
            ->get();

        return view('finance.incomes.categories', array_merge($ctx, compact('categories')));
    }

    /**
     * Store new income category.
     */
    public function storeCategory(Request $request): RedirectResponse
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        IncomeCategory::create([
            'tenant_id' => $tenantId,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_system' => false,
            'status' => 'ACTIVE',
        ]);

        return redirect()->route('finance.incomes.categories')
            ->with('success', 'Income category created successfully.');
    }
}
