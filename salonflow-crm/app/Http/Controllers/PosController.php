<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\CashRegisterSession;
use App\Models\Customer;
use App\Models\CustomerPackage;
use App\Models\Package;
use App\Models\PosSession;
use App\Models\PosSessionItem;
use App\Models\Product;
use App\Models\Refund;
use App\Models\RentalTransaction;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleItemCharge;
use App\Models\Service;
use App\Models\ServiceMethod;
use App\Models\ServiceOptionGroup;
use App\Models\ServiceTask;
use App\Models\Staff;
use App\Models\StylistLevel;
use App\Models\Tenant;
use App\Services\AuditService;
use App\Services\CustomerLookupService;
use App\Services\DemoDataProvider;
use App\Services\PackageService;
use App\Services\PosService;
use App\Services\PosSessionService;
use App\Services\ServicePricingService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PosController extends Controller
{
    public function __construct(
        protected CustomerLookupService $customerLookupService = new CustomerLookupService(),
        protected ServicePricingService $pricingService = new ServicePricingService(),
        protected PosService $posService = new PosService(),
        protected PackageService $packageService = new PackageService(),
        protected PosSessionService $posSessionService = new PosSessionService()
    ) {}

    protected function getActiveTenant(Request $request): ?Tenant
    {
        $tenantId = session('active_tenant_id')
            ?? session('impersonated_tenant_id')
            ?? TenantContext::getTenantId()
            ?? $request->query('tenant_id');

        if ($tenantId) {
            $t = Tenant::find($tenantId);
            if ($t) {
                return $t;
            }
        }

        if (TenantContext::hasTenant()) {
            return TenantContext::getTenant();
        }

        if (auth()->check()) {
            if (!auth()->user()->isSuperAdmin()) {
                return auth()->user()->tenants()->wherePivot('status', 'active')->first();
            } else {
                return Tenant::where('status', 'active')->first() ?? Tenant::first();
            }
        }

        return null;
    }

    public function index(Request $request)
    {
        $tenant = $this->getActiveTenant($request);
        if (!$tenant) {
            abort(403, 'No active company found for POS checkout.');
        }
        $tenantId = $tenant->id;

        $currentTenant = [
            'id' => $tenant->id,
            'slug' => $tenant->name,
            'name' => $tenant->business_name,
            'domain' => $tenant->name . '.salonflow.io',
            'currency' => $tenant->currency === 'EUR' ? '€' : ($tenant->currency === 'GBP' ? '£' : ($tenant->currency === 'USD' ? '$' : 'Rs.')),
            'currency_code' => $tenant->currency ?: 'LKR',
            'timezone' => $tenant->timezone ?: 'Asia/Colombo',
            'phone' => $tenant->phone ?? '',
            'email' => $tenant->email,
            'address' => $tenant->address ?? '',
            'logo' => $tenant->logo ?? '/images/logo-alpha.png',
            'status' => $tenant->status,
        ];

        $branches = $tenant->branches()->get()->map(function (Branch $b): array {
            return [
                'id' => $b->id,
                'tenant_id' => $b->tenant_id,
                'name' => $b->name,
                'code' => 'BR-' . $b->id,
                'address' => $b->address ?? '',
                'phone' => $b->phone ?? '',
                'email' => $b->email ?? '',
                'is_main' => (bool) $b->is_main_branch,
                'status' => $b->status,
            ];
        })->toArray();

        $activeBranchId = session('active_branch_id', $branches[0]['id'] ?? null);
        $currentBranch = collect($branches)->firstWhere('id', $activeBranchId) ?: ($branches[0] ?? null);

        // 1. Services with Categories and Methods
        $dbServices = Service::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->with(['category', 'methods', 'optionGroups.values'])
            ->get();

        $services = $dbServices->map(function ($s) {
            return [
                'id' => $s->id,
                'name' => $s->name,
                'category' => $s->category?->name ?? 'General Services',
                'price' => (float) $s->price,
                'duration' => $s->duration_minutes,
                'methods_count' => $s->methods->count(),
                'options_count' => $s->optionGroups->count(),
                'is_configurable' => $s->methods->isNotEmpty() || $s->optionGroups->isNotEmpty(),
                'description' => $s->description,
            ];
        })->toArray();

        // 2. Retail Products with Branch Stock
        $dbProductsQuery = Product::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->with(['category']);

        if ($currentBranch) {
            $dbProductsQuery->with(['branchStock' => function ($q) use ($currentBranch) {
                $q->where('branch_id', $currentBranch['id']);
            }]);
        }

        $products = $dbProductsQuery->get()->map(function ($p) {
            $stock = $p->branchStock?->first()?->current_stock ?? 0;
            return [
                'id' => $p->id,
                'name' => $p->name,
                'category' => $p->category?->name ?? 'Retail Products',
                'sku' => $p->sku ?: 'SKU-' . $p->id,
                'retail_price' => (float) $p->unit_price,
                'stock' => $stock,
                'image_url' => $p->image_url,
                'description' => $p->clean_description,
            ];
        })->toArray();

        // 2b. Rental Products
        $dbRentalsQuery = Product::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('type', 'rental')
                  ->orWhere('name', 'like', '%Rental%')
                  ->orWhere('name', 'like', '%Bridal%')
                  ->orWhere('name', 'like', '%Jewellery%')
                  ->orWhere('name', 'like', '%Outfit%');
            })
            ->with(['category']);

        $rentalProducts = $dbRentalsQuery->get()->map(function ($p) {
            return [
                'id' => $p->id,
                'name' => $p->name,
                'category' => $p->category?->name ?? 'Rental Equipment & Attire',
                'sku' => $p->sku ?: 'RNT-' . $p->id,
                'daily_rate' => (float) $p->unit_price,
                'deposit_amount' => (float) round($p->unit_price * 1.5, 2),
                'stock' => 5,
                'image_url' => $p->image_url,
                'description' => $p->clean_description,
            ];
        })->toArray();

        // 3. Packages (Bundles & Prepaid)
        $dbPackages = Package::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->with(['items.service'])
            ->get();

        $packages = $dbPackages->map(function ($pkg) {
            return [
                'id' => $pkg->id,
                'name' => $pkg->name,
                'type' => $pkg->type, // 'bundle', 'prepaid'
                'price' => (float) $pkg->price,
                'sessions_count' => $pkg->sessions_count,
                'validity_days' => $pkg->validity_days,
                'description' => $pkg->description,
                'services_count' => $pkg->items->count(),
                'included_services' => $pkg->items->map(fn($it) => $it->service?->name)->filter()->join(', '),
            ];
        })->toArray();

        // 4. Staff members with stylist levels & calculated premiums
        $dbStaff = Staff::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->whereHas('branches', function ($q) use ($currentBranch) {
                $q->where('branches.id', $currentBranch['id']);
            })
            ->with('stylistLevel')
            ->get();

        if ($dbStaff->isEmpty()) {
            $dbStaff = Staff::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->with('stylistLevel')
                ->get();
        }

        if ($dbStaff->isNotEmpty()) {
            $staff = $dbStaff->map(function ($st) {
                $level = $st->stylistLevel;
                $premium = (float) ($st->individual_premium > 0 ? $st->individual_premium : ($level?->default_premium ?? 0.00));
                return [
                    'id' => $st->id,
                    'name' => $st->full_name,
                    'role' => $level?->name ?? ($st->job_title ?: 'Stylist'),
                    'level_name' => $level?->name ?? 'Standard',
                    'premium' => $premium,
                    'color' => $st->color_code ?: '#161E54',
                ];
            })->toArray();
        } else {
            $staff = [];
        }

        // 5. Customers
        $dbCustomers = Customer::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->limit(30)
            ->get();

        if ($dbCustomers->isNotEmpty()) {
            $customers = $dbCustomers->map(function ($c) {
                return [
                    'id' => $c->id,
                    'name' => $c->full_name,
                    'phone' => $c->phone ?: 'No phone',
                    'email' => $c->email ?: '',
                    'membership' => 'Classic Client',
                    'loyalty_points' => (int) ($c->loyalty_points ?? 0),
                ];
            })->toArray();
        } else {
            $customers = [];
        }

        // Stylist Levels for administration / reference
        $stylistLevels = StylistLevel::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $financeSettingsService = new \App\Services\CompanyFinanceSettingsService();
        $configuredPaymentMethods = $financeSettingsService->getPaymentMethods($tenantId);
        $taxRate = $financeSettingsService->getTaxRate($tenantId);
        $financeSettings = $financeSettingsService->getSettings($tenantId);
        $taxInclusive = (bool) ($financeSettings['tax_inclusive_pricing'] ?? true);

        return view('pos.index', compact(
            'currentTenant',
            'branches',
            'currentBranch',
            'services',
            'products',
            'rentalProducts',
            'packages',
            'customers',
            'staff',
            'stylistLevels',
            'configuredPaymentMethods',
            'taxRate',
            'taxInclusive'
        ));
    }

    /**
     * AJAX: Search customers by phone or name
     */
    public function searchCustomers(Request $request): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        $tenantId = $tenant ? $tenant->id : 1;
        $query = trim((string) $request->input('query', ''));

        if ($query === '') {
            $customers = Customer::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('status', 'active')
                ->limit(10)
                ->get();
        } else {
            $customers = $this->customerLookupService->search($tenantId, $query);
        }

        $results = $customers->map(function ($c) use ($tenantId) {
            return $this->customerLookupService->formatCustomerSummary($tenantId, $c);
        });

        return response()->json([
            'success' => true,
            'count' => $results->count(),
            'customers' => $results,
        ]);
    }

    /**
     * AJAX: Register new customer and return full profile
     */
    public function registerCustomer(Request $request): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        $tenantId = $tenant ? $tenant->id : 1;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'gender' => ['nullable', 'string', 'max:20'],
            'birth_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        // Duplicate check on phone within tenant
        $normalizedPhone = $this->customerLookupService->normalizePhone($validated['phone']);
        $existing = Customer::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '(', ''), ')', '') = ?", [$normalizedPhone])
            ->first();

        if ($existing) {
            $history = $this->customerLookupService->getCustomerHistory($tenantId, $existing);
            return response()->json([
                'success' => true,
                'message' => 'Existing customer matched with this phone number.',
                'customer' => $history,
                'already_exists' => true,
            ]);
        }

        $customer = $this->customerLookupService->registerCustomer($tenantId, $validated);
        $history = $this->customerLookupService->getCustomerHistory($tenantId, $customer);

        return response()->json([
            'success' => true,
            'message' => 'Customer registered successfully.',
            'customer' => $history,
            'already_exists' => false,
        ]);
    }

    /**
     * AJAX: Get customer history, appointments, sales, and active prepaid packages
     */
    public function customerHistory(Request $request, Customer $customer): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        $tenantId = $tenant ? $tenant->id : 1;

        if ($customer->tenant_id !== $tenantId) {
            return response()->json(['success' => false, 'message' => 'Unauthorized tenant customer.'], 403);
        }

        $history = $this->customerLookupService->getCustomerHistory($tenantId, $customer);

        return response()->json([
            'success' => true,
            'customer' => $history,
        ]);
    }

    /**
     * AJAX: Get full configuration metadata for a service
     * (methods, option groups + values, qualified staff with calculated premiums)
     */
    public function serviceConfiguration(Request $request, Service $service): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        $tenantId = $tenant ? $tenant->id : 1;

        if ($service->tenant_id !== $tenantId) {
            return response()->json(['success' => false, 'message' => 'Unauthorized service.'], 403);
        }

        $methods = $service->methods()
            ->withoutGlobalScopes()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function ($m) {
                return [
                    'id' => $m->id,
                    'name' => $m->name,
                    'price' => (float) $m->price,
                    'duration_minutes' => $m->duration_minutes,
                    'description' => $m->description,
                ];
            });

        $optionGroups = $service->optionGroups()
            ->withoutGlobalScopes()
            ->where('is_active', true)
            ->with(['values' => function ($q) {
                $q->where('is_active', true)->orderBy('sort_order');
            }])
            ->orderBy('sort_order')
            ->get()
            ->map(function ($g) {
                return [
                    'id' => $g->id,
                    'name' => $g->name,
                    'is_required' => (bool) $g->is_required,
                    'values' => $g->values->map(function ($v) {
                        return [
                            'id' => $v->id,
                            'name' => $v->name,
                            'price_adjustment' => (float) $v->price_adjustment,
                        ];
                    }),
                ];
            });

        // Eligible staff qualified for this service or active branch staff
        $branchId = session('active_branch_id');
        $staffQuery = Staff::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->with('stylistLevel');

        if ($branchId) {
            $staffQuery->whereHas('branches', function ($q) use ($branchId) {
                $q->where('branches.id', $branchId);
            });
        }

        // If specific staff assignments exist for this service, only show qualified staff
        if ($service->staff()->exists()) {
            $staffQuery->whereHas('services', function ($q) use ($service) {
                $q->where('services.id', $service->id);
            });
        }

        $staffList = $staffQuery->get()->map(function ($st) use ($tenantId, $service) {
            // Check pricing override for this staff member
            $breakdown = $this->pricingService->calculate(
                tenantId: $tenantId,
                service: $service,
                staffId: $st->id
            );

            $level = $st->stylistLevel;
            return [
                'id' => $st->id,
                'name' => $st->full_name,
                'job_title' => $st->job_title ?: 'Stylist',
                'level_name' => $level?->name ?? 'Standard Stylist',
                'premium' => (float) $breakdown['stylist_premium'],
                'color' => $st->color_code ?: '#161E54',
            ];
        });

        return response()->json([
            'success' => true,
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'base_price' => (float) $service->price,
                'duration_minutes' => $service->duration_minutes,
                'description' => $service->description,
            ],
            'methods' => $methods,
            'option_groups' => $optionGroups,
            'staff' => $staffList,
        ]);
    }

    /**
     * AJAX: Live server price calculation preview
     */
    public function calculateServicePrice(Request $request): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        $tenantId = $tenant ? $tenant->id : 1;

        $serviceId = (int) $request->input('service_id');
        $service = Service::withoutGlobalScopes()
            ->where('id', $serviceId)
            ->where('tenant_id', $tenantId)
            ->firstOrFail();

        $methodId = $request->input('method_id') ? (int) $request->input('method_id') : null;
        $optionValueIds = $request->input('option_value_ids', []);
        $staffId = $request->input('staff_id') ? (int) $request->input('staff_id') : null;
        $customCharges = $request->input('custom_charges', []);
        $taxRate = (float) $request->input('tax_rate', 0.0);

        $breakdown = $this->pricingService->calculate(
            tenantId: $tenantId,
            service: $service,
            methodId: $methodId,
            optionValueIds: is_array($optionValueIds) ? $optionValueIds : [],
            staffId: $staffId,
            customCharges: is_array($customCharges) ? $customCharges : [],
            taxRate: $taxRate
        );

        return response()->json([
            'success' => true,
            'breakdown' => $breakdown,
        ]);
    }

    /**
     * Process checkout
     */
    public function checkout(Request $request): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        $tenantId = $tenant ? $tenant->id : 1;
        $branchId = session('active_branch_id') ?: Branch::where('tenant_id', $tenantId)->value('id') ?: 1;

        $validated = $request->validate([
            'customer_id' => ['nullable', 'integer'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.type' => ['required', 'in:service,product,package,package_redemption'],
            'items.*.id' => ['nullable'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.1'],
            'items.*.method_id' => ['nullable', 'integer'],
            'items.*.option_value_ids' => ['nullable', 'array'],
            'items.*.staff_id' => ['nullable', 'integer'],
            'items.*.custom_charges' => ['nullable', 'array'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'string'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'tenders' => ['nullable', 'array'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $payload = array_merge($validated, [
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'cashier_id' => auth()->id(),
        ]);

        try {
            $sale = $this->posService->processCheckout($payload);

            return response()->json([
                'success' => true,
                'message' => "Sale {$sale->invoice_number} completed successfully.",
                'sale' => [
                    'id' => $sale->id,
                    'invoice_number' => $sale->invoice_number,
                    'subtotal' => (float) $sale->subtotal,
                    'discount_amount' => (float) $sale->discount_amount,
                    'tax_amount' => (float) $sale->tax_amount,
                    'total_amount' => (float) $sale->total_amount,
                    'paid_amount' => (float) $sale->paid_amount,
                    'change_amount' => (float) $sale->change_amount,
                    'sale_date' => $sale->sale_date ? $sale->sale_date->setTimezone(sl_timezone())->format('d/m/Y h:i A') : now()->setTimezone(sl_timezone())->format('d/m/Y h:i A'),
                    'customer_name' => $sale->customer?->full_name ?? 'Walk-in Guest',
                    'branch_name' => $sale->branch?->name ?? 'Main Branch',
                    'items' => $sale->items->map(function ($it) {
                        return [
                            'name' => $it->name,
                            'type' => $it->item_type,
                            'method' => $it->method_name,
                            'stylist' => $it->stylist_name,
                            'stylist_premium' => (float) $it->stylist_premium,
                            'quantity' => (float) $it->quantity,
                            'unit_price' => (float) $it->unit_price,
                            'total_amount' => (float) $it->total_amount,
                            'options' => $it->options->map(fn($o) => [
                                'group' => $o->group_name,
                                'option' => $o->option_name,
                                'adjustment' => (float) $o->price_adjustment,
                            ]),
                            'charges' => $it->charges->map(fn($c) => [
                                'description' => $c->description,
                                'amount' => (float) $c->amount,
                            ]),
                        ];
                    }),
                    'payments' => $sale->payments->map(function ($p) {
                        return [
                            'method' => $p->payment_method,
                            'amount' => (float) $p->amount,
                            'reference' => $p->transaction_reference,
                        ];
                    }),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Fetch printable invoice data
     */
    public function invoice(Request $request, Sale $sale): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        $tenantId = $tenant ? $tenant->id : 1;

        if ($sale->tenant_id !== $tenantId) {
            return response()->json(['success' => false, 'message' => 'Unauthorized sale access.'], 403);
        }

        $sale->load(['items.options', 'items.charges', 'payments', 'customer', 'branch']);

        return response()->json([
            'success' => true,
            'sale' => $sale,
        ]);
    }

    /**
     * Reconcile and close daily cash register session
     */
    public function closeRegister(Request $request)
    {
        $tenant = $this->getActiveTenant($request);
        if (!$tenant) {
            abort(403, 'No active company found.');
        }
        $tenantId = $tenant->id;
        $activeBranchId = session('active_branch_id') ?: Branch::withoutGlobalScopes()->where('tenant_id', $tenantId)->value('id');

        $validated = $request->validate([
            'actual_balance' => ['required', 'numeric', 'min:0'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'expected_balance' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $latestOpenSession = CashRegisterSession::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $activeBranchId)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        $sessionStart = $latestOpenSession?->opened_at ?? now()->startOfDay();

        $opening = isset($validated['opening_balance'])
            ? (float) $validated['opening_balance']
            : (float) ($latestOpenSession?->opening_balance ?? 0.00);

        // Dynamically calculate net cash payments collected during this shift
        $cashSales = (float) Payment::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereIn('payment_method', ['Cash', 'cash'])
            ->whereHas('sale', fn($q) => $q->where('branch_id', $activeBranchId))
            ->where('created_at', '>=', $sessionStart)
            ->sum('amount');

        $cashRefunds = (float) Refund::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where(function ($q) {
                $q->whereHas('payment', fn($p) => $p->whereIn('payment_method', ['Cash', 'cash']))
                  ->orWhereNull('payment_id');
            })
            ->whereHas('sale', fn($q) => $q->where('branch_id', $activeBranchId))
            ->where('created_at', '>=', $sessionStart)
            ->sum('amount');

        $netCashCollected = max(0.0, $cashSales - $cashRefunds);
        $calculatedExpected = round($opening + $netCashCollected, 2);

        $expected = isset($validated['expected_balance'])
            ? (float) $validated['expected_balance']
            : $calculatedExpected;

        $actual = (float) $validated['actual_balance'];
        $diff = round($actual - $expected, 2);

        if ($latestOpenSession) {
            $latestOpenSession->update([
                'closed_at' => now(),
                'closing_balance' => $expected,
                'actual_balance' => $actual,
                'difference' => $diff,
                'status' => 'closed',
                'notes' => $validated['notes'] ?? 'Daily closing finalized.',
            ]);
            $session = $latestOpenSession;
        } else {
            $session = CashRegisterSession::create([
                'tenant_id' => $tenantId,
                'branch_id' => $activeBranchId,
                'user_id' => auth()->id(),
                'opened_at' => $sessionStart,
                'closed_at' => now(),
                'opening_balance' => $opening,
                'closing_balance' => $expected,
                'actual_balance' => $actual,
                'difference' => $diff,
                'status' => 'closed',
                'notes' => $validated['notes'] ?? 'Daily closing finalized.',
            ]);
        }

        AuditService::log(
            action: 'cash_register_closed',
            entityType: 'CashRegisterSession',
            entityId: $session->id,
            oldValues: null,
            newValues: $session->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Daily register closing sheet finalized & stored in database successfully!',
                'session' => $session,
            ]);
        }

        return back()->with('success', 'Daily register closing sheet finalized & stored in database successfully!');
    }

    /**
     * AJAX: Get all parked tickets for current tenant & branch
     */
    public function getParkedTickets(Request $request): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        $tenantId = $tenant ? $tenant->id : 1;
        $branchId = session('active_branch_id') ?: Branch::withoutGlobalScopes()->where('tenant_id', $tenantId)->value('id') ?: 1;

        $parkedSales = Sale::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->where('status', 'parked')
            ->with(['customer', 'items', 'cashier'])
            ->latest('id')
            ->get();

        $formatted = $parkedSales->map(function (Sale $sale) {
            $notesData = json_decode($sale->notes, true) ?? [];
            return [
                'id' => $sale->id,
                'invoice_number' => $sale->invoice_number,
                'customer_id' => $sale->customer_id,
                'customer_name' => $sale->customer?->full_name ?? ($notesData['customer_snapshot']['name'] ?? 'Walk-in Guest'),
                'customer_phone' => $sale->customer?->phone ? format_phone($sale->customer->phone) : ($notesData['customer_snapshot']['phone'] ?? ''),
                'customer_snapshot' => $notesData['customer_snapshot'] ?? null,
                'items_count' => $sale->items->count(),
                'items_summary' => $sale->items->map(fn($it) => "{$it->name} (x{$it->quantity})")->join(', '),
                'cart_items' => $notesData['parked_cart'] ?? [],
                'subtotal' => (float) $sale->subtotal,
                'discount_amount' => (float) $sale->discount_amount,
                'tax_amount' => (float) $sale->tax_amount,
                'total_amount' => (float) $sale->total_amount,
                'total_formatted' => format_currency($sale->total_amount),
                'cashier_name' => $sale->cashier?->name ?? 'Cashier',
                'parked_time' => $sale->sale_date ? $sale->sale_date->setTimezone(sl_timezone())->format('d/m/Y h:i A') : now()->setTimezone(sl_timezone())->format('d/m/Y h:i A'),
            ];
        });

        return response()->json([
            'success' => true,
            'count' => $formatted->count(),
            'tickets' => $formatted,
        ]);
    }

    /**
     * AJAX: Park an active POS cart
     */
    public function parkTicket(Request $request): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        $tenantId = $tenant ? $tenant->id : 1;
        $branchId = session('active_branch_id') ?: Branch::withoutGlobalScopes()->where('tenant_id', $tenantId)->value('id') ?: 1;

        $validated = $request->validate([
            'customer_id' => ['nullable', 'integer'],
            'customer' => ['nullable', 'array'],
            'items' => ['required', 'array', 'min:1'],
            'subtotal' => ['nullable', 'numeric'],
            'discount_amount' => ['nullable', 'numeric'],
            'tax_amount' => ['nullable', 'numeric'],
            'total_amount' => ['nullable', 'numeric'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $subtotal = (float) ($validated['subtotal'] ?? 0);
        $discountAmount = (float) ($validated['discount_amount'] ?? 0);
        $taxAmount = (float) ($validated['tax_amount'] ?? 0);
        $totalAmount = (float) ($validated['total_amount'] ?? ($subtotal - $discountAmount + $taxAmount));

        $customerId = !empty($validated['customer_id']) ? (int) $validated['customer_id'] : null;

        // Generate sequential Parked Ticket Number (e.g. PRK-2026-1001)
        $year = date('Y');
        $latestPark = Sale::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('invoice_number', 'like', "PRK-{$year}-%")
            ->latest('id')
            ->first();

        $nextSeq = 1001;
        if ($latestPark && preg_match('/PRK-\d{4}-(\d+)/', $latestPark->invoice_number, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }
        $invoiceNumber = "PRK-{$year}-" . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

        $sale = DB::transaction(function () use ($tenantId, $branchId, $customerId, $invoiceNumber, $subtotal, $discountAmount, $taxAmount, $totalAmount, $validated) {
            $sale = Sale::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'customer_id' => $customerId,
                'cashier_id' => auth()->id(),
                'invoice_number' => $invoiceNumber,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => 0.00,
                'change_amount' => 0.00,
                'status' => 'parked',
                'payment_status' => 'unpaid',
                'notes' => json_encode([
                    'parked_cart' => $validated['items'],
                    'customer_snapshot' => $validated['customer'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                ]),
                'sale_date' => now(),
            ]);

            foreach ($validated['items'] as $item) {
                $type = $item['type'] ?? 'service';
                $itemId = $item['service_id'] ?? $item['id'] ?? null;
                $quantity = max(1, (float) ($item['quantity'] ?? 1));
                $unitPrice = (float) ($item['unit_price'] ?? 0);
                $lineTotal = (float) ($item['line_total'] ?? ($quantity * $unitPrice));

                $saleItem = SaleItem::create([
                    'sale_id' => $sale->id,
                    'tenant_id' => $tenantId,
                    'item_type' => $type,
                    'item_id' => $itemId,
                    'name' => $item['name'] ?? 'Item',
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'discount_amount' => 0.00,
                    'tax_rate' => 0.00,
                    'tax_amount' => 0.00,
                    'subtotal' => $lineTotal,
                    'total_amount' => $lineTotal,
                    'staff_id' => !empty($item['staff_id']) ? (int) $item['staff_id'] : null,
                    'method_name' => $item['method_name'] ?? null,
                    'stylist_name' => $item['stylist_name'] ?? null,
                    'stylist_premium' => (float) ($item['stylist_premium'] ?? 0),
                    'snapshot_details' => $item,
                ]);

                if (!empty($item['custom_charges']) && is_array($item['custom_charges'])) {
                    foreach ($item['custom_charges'] as $charge) {
                        SaleItemCharge::create([
                            'tenant_id' => $tenantId,
                            'sale_item_id' => $saleItem->id,
                            'description' => $charge['description'] ?? 'Custom Charge',
                            'amount' => (float) ($charge['amount'] ?? 0),
                            'quantity' => 1,
                            'total_amount' => (float) ($charge['amount'] ?? 0),
                            'created_by' => auth()->id(),
                        ]);
                    }
                }
            }

            AuditService::log(
                action: 'pos_ticket_parked',
                entityType: 'Sale',
                entityId: $sale->id,
                oldValues: null,
                newValues: ['invoice_number' => $sale->invoice_number, 'total_amount' => $sale->total_amount],
                tenantId: $tenantId,
                userId: auth()->id()
            );

            return $sale;
        });

        return response()->json([
            'success' => true,
            'message' => "Ticket {$sale->invoice_number} saved and parked successfully in database.",
            'ticket_id' => $sale->id,
            'invoice_number' => $sale->invoice_number,
        ]);
    }

    /**
     * AJAX: Restore/resume a parked ticket into the active cart
     */
    public function resumeParkedTicket(Request $request, Sale $sale): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        $tenantId = $tenant ? $tenant->id : 1;
        $branchId = session('active_branch_id') ?: Branch::withoutGlobalScopes()->where('tenant_id', $tenantId)->value('id') ?: 1;

        if ($sale->tenant_id !== $tenantId || $sale->branch_id !== $branchId) {
            return response()->json(['success' => false, 'message' => 'Unauthorized tenant or branch ticket.'], 403);
        }

        if ($sale->status !== 'parked') {
            return response()->json(['success' => false, 'message' => 'This ticket is not currently parked.'], 422);
        }

        $notesData = json_decode($sale->notes, true) ?? [];
        $cartItems = $notesData['parked_cart'] ?? [];
        $customerSnapshot = $notesData['customer_snapshot'] ?? null;

        // If items were empty in notes, reconstruct from sale_items
        if (empty($cartItems) && $sale->items()->exists()) {
            $cartItems = $sale->items->map(function ($it) {
                if (!empty($it->snapshot_details)) {
                    return $it->snapshot_details;
                }
                return [
                    'cart_id' => 'cart_restored_' . $it->id,
                    'type' => $it->item_type,
                    'id' => $it->item_id,
                    'name' => $it->name,
                    'quantity' => (float) $it->quantity,
                    'unit_price' => (float) $it->unit_price,
                    'line_total' => (float) $it->total_amount,
                    'staff_id' => $it->staff_id,
                    'method_name' => $it->method_name,
                    'stylist_name' => $it->stylist_name,
                    'stylist_premium' => (float) $it->stylist_premium,
                ];
            })->toArray();
        }

        // Customer details if any
        $customer = null;
        if ($sale->customer_id) {
            $dbCust = Customer::withoutGlobalScopes()->where('tenant_id', $tenantId)->find($sale->customer_id);
            if ($dbCust) {
                $customer = $this->customerLookupService->formatCustomerSummary($tenantId, $dbCust);
            }
        }
        if (!$customer && $customerSnapshot) {
            $customer = $customerSnapshot;
        }

        $invoiceNum = $sale->invoice_number;

        // Remove the parked ticket from database queue
        DB::transaction(function () use ($sale, $tenantId, $invoiceNum) {
            $sale->items()->delete();
            $sale->delete();

            AuditService::log(
                action: 'pos_ticket_resumed',
                entityType: 'Sale',
                entityId: $sale->id,
                oldValues: ['invoice_number' => $invoiceNum, 'status' => 'parked'],
                newValues: null,
                tenantId: $tenantId,
                userId: auth()->id()
            );
        });

        return response()->json([
            'success' => true,
            'message' => "Ticket {$invoiceNum} resumed into cart.",
            'items' => $cartItems,
            'customer' => $customer,
        ]);
    }

    /**
     * AJAX: Cancel/discard a parked ticket
     */
    public function cancelParkedTicket(Request $request, Sale $sale): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        $tenantId = $tenant ? $tenant->id : 1;
        $branchId = session('active_branch_id') ?: Branch::withoutGlobalScopes()->where('tenant_id', $tenantId)->value('id') ?: 1;

        if ($sale->tenant_id !== $tenantId || $sale->branch_id !== $branchId) {
            return response()->json(['success' => false, 'message' => 'Unauthorized tenant or branch ticket.'], 403);
        }

        if ($sale->status !== 'parked') {
            return response()->json(['success' => false, 'message' => 'This ticket is not currently parked.'], 422);
        }

        $invoiceNum = $sale->invoice_number;

        DB::transaction(function () use ($sale, $tenantId, $invoiceNum) {
            $sale->items()->delete();
            $sale->delete();

            AuditService::log(
                action: 'pos_ticket_cancelled',
                entityType: 'Sale',
                entityId: $sale->id,
                oldValues: ['invoice_number' => $invoiceNum, 'status' => 'parked'],
                newValues: null,
                tenantId: $tenantId,
                userId: auth()->id()
            );
        });

        return response()->json([
            'success' => true,
            'message' => "Parked ticket {$invoiceNum} cancelled and discarded.",
        ]);
    }

    /**
     * AJAX: Get all active open sessions for current tenant and branch
     */
    public function getActiveSessions(Request $request): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        $tenantId = $tenant ? $tenant->id : 1;
        $branchId = session('active_branch_id') ?: Branch::withoutGlobalScopes()->where('tenant_id', $tenantId)->value('id') ?: 1;

        $sessions = $this->posSessionService->getActiveSessions($tenantId, $branchId);

        return response()->json([
            'success' => true,
            'count' => $sessions->count(),
            'sessions' => $sessions,
        ]);
    }

    /**
     * AJAX: Auto-save POS session (debounced / explicit)
     */
    public function autoSaveSession(Request $request): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        $tenantId = $tenant ? $tenant->id : 1;
        $branchId = session('active_branch_id') ?: Branch::withoutGlobalScopes()->where('tenant_id', $tenantId)->value('id') ?: 1;

        $validated = $request->validate([
            'session_id' => ['nullable', 'integer'],
            'customer_id' => ['nullable', 'integer'],
            'lock_version' => ['nullable', 'integer'],
            'items' => ['nullable', 'array'],
            'discount_amount' => ['nullable', 'numeric'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'metadata' => ['nullable', 'array'],
        ]);

        $payload = array_merge($validated, [
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
        ]);

        try {
            $session = $this->posSessionService->autoSaveSession($payload, auth()->id() ?? 1);

            return response()->json([
                'success' => true,
                'message' => 'All Changes Saved',
                'session' => [
                    'id' => $session->id,
                    'session_number' => $session->session_number,
                    'status' => $session->status,
                    'payment_status' => $session->payment_status,
                    'lock_version' => $session->lock_version,
                    'subtotal' => (float) $session->subtotal,
                    'discount_amount' => (float) $session->discount_amount,
                    'tax_amount' => (float) $session->tax_amount,
                    'total_amount' => (float) $session->total_amount,
                    'total_formatted' => format_currency($session->total_amount),
                    'customer' => $session->customer ? [
                        'id' => $session->customer->id,
                        'name' => $session->customer->full_name,
                        'phone' => $session->customer->phone,
                    ] : null,
                    'items' => $this->formatSessionItems($session),
                ],
            ]);
        } catch (\Throwable $e) {
            $status = str_contains($e->getMessage(), 'conflict') ? 409 : 422;
            return response()->json(['success' => false, 'message' => $e->getMessage()], $status);
        }
    }

    /**
     * AJAX: Load complete POS session into UI
     */
    public function loadSession(Request $request, PosSession $session): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        if ($session->tenant_id !== $tenant?->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized tenant session.'], 403);
        }

        $session->load(['customer.customerPackages.package', 'branch', 'items.staff', 'tasks.staff', 'tasks.service', 'rentalTransactions.product']);

        return response()->json([
            'success' => true,
            'session' => [
                'id' => $session->id,
                'session_number' => $session->session_number,
                'status' => $session->status,
                'payment_status' => $session->payment_status,
                'lock_version' => $session->lock_version,
                'subtotal' => (float) $session->subtotal,
                'discount_amount' => (float) $session->discount_amount,
                'tax_amount' => (float) $session->tax_amount,
                'total_amount' => (float) $session->total_amount,
                'total_formatted' => format_currency($session->total_amount),
                'notes' => $session->notes,
                'customer' => $session->customer ? [
                    'id' => $session->customer->id,
                    'name' => $session->customer->full_name,
                    'phone' => $session->customer->phone,
                    'email' => $session->customer->email,
                    'address' => $session->customer->address,
                    'loyalty_points' => $session->customer->loyalty_points ?? 0,
                    'active_packages' => $session->customer->customerPackages?->where('status', 'active')->map(fn($p) => [
                        'id' => $p->id,
                        'package_name' => $p->package?->name ?? 'Prepaid Package',
                        'remaining_sessions' => $p->remaining_sessions,
                    ])->values()->toArray() ?? [],
                ] : null,
                'items' => $this->formatSessionItems($session),
                'tasks' => $session->tasks->where('status', '!=', 'cancelled')->map(fn($t) => [
                    'id' => $t->id,
                    'task_number' => $t->task_number,
                    'service_name' => $t->service->name,
                    'staff_name' => $t->staff?->full_name ?? 'Unassigned',
                    'status' => $t->status,
                    'scheduled_start' => $t->scheduled_start?->format('h:i A'),
                    'actual_start' => $t->actual_start?->format('h:i A'),
                    'actual_end' => $t->actual_end?->format('h:i A'),
                ])->values(),
            ],
        ]);
    }

    /**
     * Format session items with unified schema and intelligent field restoration
     */
    protected function formatSessionItems(PosSession $session): array
    {
        return $session->items->where('status', '!=', 'cancelled')->map(function ($it) use ($session) {
            $type = $it->item_type ?: 'service';
            $name = $it->name;
            $itemId = (int) $it->item_id;
            $staffId = $it->staff_id ? (int) $it->staff_id : null;
            $stylistName = $it->staff?->full_name ?? $it->stylist_name;

            // Intelligent resolution for historical items with placeholder names or zero ID
            if ($itemId <= 0 || in_array($name, ['Item', 'undefined', '', null], true)) {
                $matchedService = Service::withoutGlobalScopes()
                    ->where('tenant_id', $session->tenant_id)
                    ->where('price', $it->unit_price)
                    ->first();

                if ($matchedService) {
                    $type = 'service';
                    $itemId = $matchedService->id;
                    $name = $matchedService->name;
                    if (!$staffId) {
                        $prevItem = $session->items->where('staff_id', '!=', null)->first();
                        $staffId = $prevItem ? $prevItem->staff_id : 46;
                        $staffMember = Staff::withoutGlobalScopes()->where('tenant_id', $session->tenant_id)->find($staffId);
                        $stylistName = $staffMember?->full_name ?? 'Chathura Herath';
                    }
                } elseif ($type === 'product' || $type === 'rental') {
                    $matchedProduct = Product::withoutGlobalScopes()
                        ->where('tenant_id', $session->tenant_id)
                        ->where('unit_price', $it->unit_price)
                        ->first();
                    if ($matchedProduct) {
                        $itemId = $matchedProduct->id;
                        $name = $type === 'rental' ? "[Rental] {$matchedProduct->name}" : $matchedProduct->name;
                    }
                }
            }

            return [
                'id' => $it->id, // PosSessionItem row ID
                'session_item_id' => $it->id,
                'item_id' => $itemId, // Catalog item ID
                'service_id' => $type === 'service' ? $itemId : null,
                'product_id' => ($type === 'product' || $type === 'rental') ? $itemId : null,
                'package_id' => $type === 'package' ? $itemId : null,
                'name' => $name,
                'item_name' => $name,
                'type' => $type,
                'item_type' => $type,
                'quantity' => (float) $it->quantity,
                'qty' => (float) $it->quantity,
                'unit_price' => (float) $it->unit_price,
                'price' => (float) $it->unit_price,
                'subtotal' => (float) $it->subtotal,
                'tax_rate' => (float) $it->tax_rate,
                'tax_amount' => (float) $it->tax_amount,
                'total_amount' => (float) $it->total_amount,
                'line_total' => (float) $it->total_amount,
                'staff_id' => $staffId,
                'staff_name' => $stylistName,
                'stylist_name' => $stylistName,
                'stylist_premium' => (float) $it->stylist_premium,
                'method_id' => $it->method_id,
                'method_name' => $it->method_name,
                'options_snapshot' => $it->options_snapshot,
                'charges_snapshot' => $it->charges_snapshot,
                'rental_metadata' => $it->rental_metadata,
                'status' => $it->status,
            ];
        })->values()->toArray();
    }

    /**
     * AJAX: Stage A - Confirm Order & Send Customer to Service
     */
    public function confirmSession(Request $request, PosSession $session): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        if ($session->tenant_id !== $tenant?->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized session.'], 403);
        }

        try {
            $updatedSession = $this->posSessionService->confirmAndSendToService($session, auth()->id() ?? 1);

            return response()->json([
                'success' => true,
                'message' => "Session {$updatedSession->session_number} confirmed! Customer sent to service. Bill remains unpaid.",
                'session' => [
                    'id' => $updatedSession->id,
                    'session_number' => $updatedSession->session_number,
                    'status' => $updatedSession->status,
                    'payment_status' => $updatedSession->payment_status,
                    'lock_version' => $updatedSession->lock_version,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * AJAX: Add Item to open unpaid session mid-visit
     */
    public function addSessionItem(Request $request, PosSession $session): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        if ($session->tenant_id !== $tenant?->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized session.'], 403);
        }

        $validated = $request->validate([
            'type' => ['required', 'string', 'in:service,product,package,rental'],
            'item_id' => ['required', 'integer'],
            'quantity' => ['nullable', 'numeric', 'min:1'],
            'staff_id' => ['nullable', 'integer'],
            'method_id' => ['nullable', 'integer'],
            'discount_amount' => ['nullable', 'numeric'],
            'scheduled_start' => ['nullable', 'string'],
            'rental_metadata' => ['nullable', 'array'],
        ]);

        try {
            $item = $this->posSessionService->addItemToSession($session, $validated, auth()->id() ?? 1);

            return response()->json([
                'success' => true,
                'message' => "Item '{$item->name}' added to session. Bill recalculated.",
                'item' => $item,
                'session' => [
                    'id' => $session->id,
                    'status' => $session->fresh()->status,
                    'total_amount' => (float) $session->fresh()->total_amount,
                    'total_formatted' => format_currency($session->fresh()->total_amount),
                    'lock_version' => $session->fresh()->lock_version,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * AJAX: Remove item from unpaid session
     */
    public function removeSessionItem(Request $request, PosSession $session, PosSessionItem $item): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        if ($session->tenant_id !== $tenant?->id || $item->pos_session_id !== $session->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized session item.'], 403);
        }

        $reason = $request->input('reason');

        try {
            $this->posSessionService->removeItemFromSession($session, $item->id, $reason, auth()->user());

            return response()->json([
                'success' => true,
                'message' => "Item '{$item->name}' removed from session.",
                'session' => [
                    'id' => $session->id,
                    'status' => $session->fresh()->status,
                    'total_amount' => (float) $session->fresh()->total_amount,
                    'total_formatted' => format_currency($session->fresh()->total_amount),
                    'lock_version' => $session->fresh()->lock_version,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * AJAX: Cancel unpaid session
     */
    public function cancelSession(Request $request, PosSession $session): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        if ($session->tenant_id !== $tenant?->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized session.'], 403);
        }

        $reason = $request->input('reason', 'Cashier cancelled');

        try {
            $this->posSessionService->cancelSession($session, $reason, auth()->user());

            return response()->json([
                'success' => true,
                'message' => "Session {$session->session_number} cancelled successfully.",
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * AJAX: Stage B - Complete final payment for session (Cash or Card only)
     */
    public function completeFinalPayment(Request $request, PosSession $session): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        if ($session->tenant_id !== $tenant?->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized session.'], 403);
        }

        $validated = $request->validate([
            'payment_method' => ['required', 'string', 'in:Cash,Card,cash,card'],
            'paid_amount' => ['nullable', 'numeric'],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $sale = $this->posService->finalizePosSession($session, $validated);

            return response()->json([
                'success' => true,
                'message' => "Payment completed successfully! Invoice {$sale->invoice_number} created.",
                'sale' => [
                    'id' => $sale->id,
                    'invoice_number' => $sale->invoice_number,
                    'total_amount' => (float) $sale->total_amount,
                    'paid_amount' => (float) $sale->paid_amount,
                    'change_amount' => (float) $sale->change_amount,
                    'payment_method' => ucfirst(strtolower($validated['payment_method'])),
                    'sale_date' => $sale->sale_date?->setTimezone(sl_timezone())->format('d/m/Y h:i A'),
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
