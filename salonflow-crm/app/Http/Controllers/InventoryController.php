<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\GoodsReceipt;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Services\AuditService;
use App\Services\DemoDataProvider;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class InventoryController extends Controller
{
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
            'domain' => $tenant->name . '.salonflow.io',
            'currency' => $tenant->currency === 'EUR' ? '€' : ($tenant->currency === 'GBP' ? '£' : ($tenant->currency === 'USD' ? '$' : 'Rs.')),
            'currency_code' => $tenant->currency ?: 'LKR',
            'timezone' => $tenant->timezone ?: 'Asia/Colombo',
            'phone' => $tenant->phone ?? '',
            'email' => $tenant->email,
            'address' => $tenant->address ?? '',
            'logo' => $tenant->logo ?? '/images/logo-alpha.png',
            'branches_count' => 0,
            'status' => $tenant->status,
            'created_at' => $tenant->created_at->format('Y-m-d'),
        ];

        $branchModels = $tenant->branches()->withCount('staff')->get();
        $currentTenant['branches_count'] = $branchModels->count();

        $branches = $branchModels->map(function (Branch $b): array {
            return [
                'id' => $b->id,
                'tenant_id' => $b->tenant_id,
                'name' => $b->name,
                'code' => 'BR-' . $b->id,
                'address' => $b->address ?? '',
                'phone' => $b->phone ?? '',
                'email' => $b->email ?? '',
                'is_main' => (bool) $b->is_main_branch,
                'staff_count' => (int) ($b->staff_count ?? 0),
                'chairs' => 8,
                'status' => $b->status,
                'hours' => '08:30 AM - 08:30 PM',
            ];
        })->toArray();

        $activeBranchId = session('active_branch_id');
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

    public function products(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $branchId = $ctx['currentBranch']['id'] ?? null;

        $dbProducts = Product::where('tenant_id', $tenantId)->with(['category', 'supplier', 'branchStocks'])->get();
        if ($dbProducts->isNotEmpty()) {
            $products = $dbProducts->map(function ($p) use ($branchId) {
                $stock = $p->branchStocks->firstWhere('branch_id', $branchId)?->current_stock ?? 0;
                $isLow = $stock <= $p->min_stock_alert;

                return [
                    'id' => $p->id,
                    'sku' => $p->sku,
                    'name' => $p->name,
                    'barcode' => $p->barcode ?? '89345001' . $p->id,
                    'category_id' => $p->category_id,
                    'category' => $p->category?->name ?? 'Retail Product',
                    'cost_price' => (float) $p->cost_price,
                    'retail_price' => (float) $p->unit_price,
                    'stock' => $stock,
                    'reorder_level' => $p->min_stock_alert,
                    'branch_id' => $branchId,
                    'supplier' => $p->supplier?->name ?? 'Salon Direct',
                    'status' => $isLow ? 'Low Stock' : ($p->is_active ? 'In Stock' : 'Inactive'),
                    'status_class' => $isLow ? 'warning' : ($p->is_active ? 'success' : 'danger'),
                    'image_url' => $p->image_url,
                    'image_path' => $p->image_path,
                    'type' => $p->type ?? 'retail',
                    'description' => $p->clean_description,
                ];
            })->toArray();
        } else {
            $products = [];
        }

        $categories = ProductCategory::where('tenant_id', $tenantId)->get();
        $suppliers = Supplier::where('tenant_id', $tenantId)->get();

        return view('inventory.products', array_merge($ctx, compact('products', 'categories', 'suppliers')));
    }

    public function storeProduct(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        // Normalize alias field names from quick modal
        if (!$request->has('unit_price') && $request->has('retail_price')) {
            $request->merge(['unit_price' => $request->input('retail_price')]);
        }
        if (!$request->has('initial_stock') && $request->has('stock_quantity')) {
            $request->merge(['initial_stock' => $request->input('stock_quantity')]);
        }
        if (!$request->has('min_stock_alert') && $request->has('low_stock_threshold')) {
            $request->merge(['min_stock_alert' => $request->input('low_stock_threshold')]);
        }
        if (!$request->input('sku')) {
            $request->merge(['sku' => 'SKU-' . strtoupper(substr(md5(uniqid()), 0, 8))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:50'],
            'category_id' => ['nullable', \Illuminate\Validation\Rule::exists('product_categories', 'id')->where('tenant_id', $tenantId)],
            'type' => ['nullable', 'in:retail,backbar,both'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'initial_stock' => ['nullable', 'integer', 'min:0'],
            'min_stock_alert' => ['nullable', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'product_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'], // 5MB max
        ]);

        if (empty($validated['category_id'])) {
            $cat = ProductCategory::firstOrCreate(
                ['tenant_id' => $tenantId, 'name' => 'General Retail'],
                ['description' => 'General Product Category', 'is_active' => true]
            );
            $validated['category_id'] = $cat->id;
        }

        $imagePath = null;
        if ($request->hasFile('product_image')) {
            $imagePath = $request->file('product_image')->store("tenants/{$tenantId}/products", 'public');
        }

        $desc = $validated['description'] ?? '';
        $hasImageCol = Schema::hasColumn('products', 'image_path');

        $data = [
            'tenant_id' => $tenantId,
            'name' => $validated['name'],
            'sku' => $validated['sku'],
            'category_id' => $validated['category_id'],
            'type' => $validated['type'] ?? 'retail',
            'unit_price' => $validated['unit_price'],
            'cost_price' => $validated['cost_price'],
            'min_stock_alert' => $validated['min_stock_alert'] ?? 5,
            'is_active' => true,
        ];

        if ($hasImageCol) {
            $data['image_path'] = $imagePath;
            $data['description'] = $desc;
        } else {
            // Safe fallback metadata prefix when column migration pending
            $data['description'] = $imagePath ? "__IMG__:{$imagePath}\n{$desc}" : $desc;
        }

        $product = Product::create($data);

        $branchId = $ctx['currentBranch']['id'] ?? null;
        if (!$branchId) {
            $branchId = Branch::where('tenant_id', $tenantId)->value('id');
        }

        if ($branchId) {
            $initialStock = $validated['initial_stock'] ?? 0;
            BranchStock::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'product_id' => $product->id,
                'current_stock' => $initialStock,
                'reserved_stock' => 0,
                'alert_threshold' => $product->min_stock_alert,
            ]);

            if ($initialStock > 0) {
                StockMovement::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'product_id' => $product->id,
                    'type' => 'initial_intake',
                    'quantity' => $initialStock,
                    'unit_cost' => $product->cost_price,
                    'reference_type' => 'opening_stock',
                    'notes' => 'Opening inventory balance on product SKU creation',
                    'user_id' => auth()->id() ?? 1,
                ]);
            }
        }

        AuditService::log(
            action: 'product_created',
            entityType: 'Product',
            entityId: $product->id,
            oldValues: null,
            newValues: $product->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Product '{$product->name}' added to inventory.",
                'product' => $product,
            ]);
        }

        return back()->with('success', "Product '{$product->name}' added to inventory.");
    }

    public function updateProduct(Request $request, Product $product)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($product->tenant_id !== $tenantId) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:50'],
            'category_id' => ['nullable', 'exists:product_categories,id'],
            'type' => ['nullable', 'in:retail,backbar,both'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'min_stock_alert' => ['nullable', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'product_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
        ]);

        $imagePath = $product->image_path;

        // Handle image removal
        if ($request->boolean('remove_image')) {
            if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = null;
        }

        // Handle image replacement/upload
        if ($request->hasFile('product_image')) {
            if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('product_image')->store("tenants/{$tenantId}/products", 'public');
        }

        $desc = $validated['description'] ?? $product->clean_description;
        $hasImageCol = Schema::hasColumn('products', 'image_path');

        $updateData = [
            'name' => $validated['name'],
            'sku' => $validated['sku'],
            'category_id' => $validated['category_id'] ?? $product->category_id,
            'type' => $validated['type'] ?? $product->type,
            'unit_price' => $validated['unit_price'],
            'cost_price' => $validated['cost_price'],
            'min_stock_alert' => $validated['min_stock_alert'] ?? $product->min_stock_alert,
        ];

        if ($hasImageCol) {
            $updateData['image_path'] = $imagePath;
            $updateData['description'] = $desc;
        } else {
            $updateData['description'] = $imagePath ? "__IMG__:{$imagePath}\n{$desc}" : $desc;
        }

        $oldValues = $product->toArray();
        $product->update($updateData);

        AuditService::log(
            action: 'product_updated',
            entityType: 'Product',
            entityId: $product->id,
            oldValues: $oldValues,
            newValues: $product->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Product '{$product->name}' details and image updated.");
    }

    public function deleteProductImage(Product $product)
    {
        $ctx = $this->getContext(request());
        $tenantId = $ctx['currentTenant']['id'];
        if ($product->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized product access.');
        }

        $imagePath = $product->image_path;
        if ($imagePath && Storage::disk('public')->exists($imagePath)) {
            Storage::disk('public')->delete($imagePath);
        }

        $hasImageCol = Schema::hasColumn('products', 'image_path');
        if ($hasImageCol) {
            $product->update(['image_path' => null]);
        } else {
            $product->update(['description' => $product->clean_description]);
        }

        return back()->with('success', "Product image removed.");
    }

    public function stock(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $branchId = $ctx['currentBranch']['id'] ?? null;

        $dbProducts = Product::where('tenant_id', $tenantId)->with(['category', 'branchStocks'])->get();
        if ($dbProducts->isNotEmpty()) {
            $products = $dbProducts->map(function ($p) use ($branchId) {
                $bs = $p->branchStocks->firstWhere('branch_id', $branchId);
                $stock = $bs ? $bs->current_stock : 0;
                $isLow = $stock <= $p->min_stock_alert;

                return [
                    'id' => $p->id,
                    'sku' => $p->sku,
                    'name' => $p->name,
                    'category' => $p->category?->name ?? 'Retail Product',
                    'stock' => $stock,
                    'reorder_level' => $p->min_stock_alert,
                    'status' => $isLow ? 'Low Stock' : 'In Stock',
                ];
            })->toArray();
        } else {
            $products = [];
        }

        $dbMovements = StockMovement::where('tenant_id', $tenantId)
            ->with(['product', 'user'])
            ->latest()
            ->take(20)
            ->get();

        if ($dbMovements->isNotEmpty()) {
            $movements = $dbMovements->map(function ($m) {
                return [
                    'id' => $m->id,
                    'date' => $m->created_at->format('Y-m-d h:i A'),
                    'product' => $m->product?->name ?? 'General Stock Item',
                    'type' => ucfirst(str_replace('_', ' ', $m->type)),
                    'qty' => $m->quantity,
                    'ref' => $m->reference_type ? "{$m->reference_type} #{$m->reference_id}" : ($m->notes ?? 'ADJ-' . $m->id),
                    'staff' => $m->user?->name ?? 'Manager',
                ];
            })->toArray();
        } else {
            $movements = [];
        }

        return view('inventory.stock', array_merge($ctx, compact('products', 'movements')));
    }

    public function adjustStock(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $branchId = $ctx['currentBranch']['id'] ?? null;

        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'adjustment_type' => ['required', 'string'],
            'new_quantity' => ['required', 'integer', 'min:0'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $product = Product::where('tenant_id', $tenantId)->findOrFail($validated['product_id']);

        DB::transaction(function () use ($tenantId, $branchId, $product, $validated) {
            $branchStock = BranchStock::firstOrCreate(
                ['tenant_id' => $tenantId, 'branch_id' => $branchId, 'product_id' => $product->id],
                ['current_stock' => 0, 'reserved_stock' => 0, 'alert_threshold' => $product->min_stock_alert]
            );

            $oldStock = $branchStock->current_stock;
            $newStock = (int) $validated['new_quantity'];
            $difference = $newStock - $oldStock;

            $branchStock->current_stock = $newStock;
            $branchStock->save();

            $movementType = 'adjustment';
            if (str_contains(strtolower($validated['adjustment_type']), 'damage')) {
                $movementType = 'damage';
            } elseif (str_contains(strtolower($validated['adjustment_type']), 'backbar')) {
                $movementType = 'salon_consumption';
            }

            StockMovement::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'product_id' => $product->id,
                'type' => $movementType,
                'quantity' => $difference,
                'unit_cost' => $product->cost_price,
                'reference_type' => 'manual_reconciliation',
                'notes' => $validated['reason'],
                'user_id' => auth()->id() ?? 1,
            ]);

            AuditService::log(
                action: 'stock_adjusted',
                entityType: 'BranchStock',
                entityId: $branchStock->id,
                oldValues: ['current_stock' => $oldStock],
                newValues: ['current_stock' => $newStock, 'notes' => $validated['reason']],
                tenantId: $tenantId,
                userId: auth()->id()
            );
        });

        return back()->with('success', "Stock count for '{$product->name}' updated to {$validated['new_quantity']} units.");
    }

    public function suppliers(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $dbSuppliers = Supplier::where('tenant_id', $tenantId)->withCount(['purchaseOrders'])->get();

        if ($dbSuppliers->isNotEmpty()) {
            $suppliers = $dbSuppliers->map(function ($s) {
                return [
                    'id' => $s->id,
                    'name' => $s->name,
                    'contact_person' => $s->contact_name ?? 'Representative',
                    'email' => $s->email ?? '',
                    'phone' => $s->phone ? format_phone($s->phone) : 'No phone',
                    'address' => $s->address ?? '',
                    'city' => $s->city ?? '',
                    'district' => $s->district ?? '',
                    'province' => $s->province ?? '',
                    'postal_code' => $s->postal_code ?? '',
                    'category' => $s->notes ?? 'Professional Salon Supplies',
                    'lead_time' => '2-3 business days',
                    'active_orders' => $s->purchase_orders_count,
                    'rating' => 4.9,
                ];
            })->toArray();
        } else {
            $suppliers = [];
        }

        return view('inventory.suppliers', array_merge($ctx, compact('suppliers')));
    }

    public function storeSupplier(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (!empty($validated['phone'])) {
            $validated['phone'] = \App\Services\SriLankanLocalizationService::normalizePhoneNumber($validated['phone']);
        }

        $supplier = Supplier::create(array_merge($validated, [
            'tenant_id' => $tenantId,
            'is_active' => true,
        ]));

        AuditService::log(
            action: 'supplier_created',
            entityType: 'Supplier',
            entityId: $supplier->id,
            oldValues: null,
            newValues: $supplier->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Supplier '{$supplier->name}' added successfully.");
    }

    public function purchaseOrders(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $dbPOs = PurchaseOrder::where('tenant_id', $tenantId)
            ->with(['supplier', 'creator', 'branch', 'items.product', 'goodsReceipts', 'supplierBills'])
            ->latest('order_date')
            ->get();

        if ($dbPOs->isNotEmpty()) {
            $purchaseOrders = $dbPOs->map(function ($po) {
                $totalOrdered = $po->items->sum('quantity_ordered');
                $totalReceived = $po->items->sum('quantity_received');

                $totalBilled = $po->supplierBills->sum('total_amount');
                $totalPaid = $po->supplierBills->sum('amount_paid');
                if ($totalPaid >= $totalBilled && $totalBilled > 0) {
                    $paymentStatus = 'Paid';
                } elseif ($totalPaid > 0) {
                    $paymentStatus = 'Partially Paid';
                } elseif ($totalBilled > 0) {
                    $paymentStatus = 'Unpaid';
                } else {
                    $paymentStatus = 'Unbilled';
                }

                return [
                    'id' => $po->id,
                    'po_number' => $po->order_number,
                    'supplier_id' => $po->supplier_id,
                    'supplier' => $po->supplier?->name ?? 'Salon Wholesale',
                    'supplier_email' => $po->supplier?->email ?? '',
                    'branch_id' => $po->branch_id,
                    'branch' => $po->branch?->name ?? 'Main Branch',
                    'items_count' => $po->items->count(),
                    'total_cost' => (float) $po->total_amount,
                    'raw_status' => strtolower($po->status),
                    'status' => ucwords(str_replace('_', ' ', $po->status)),
                    'receiving_status' => ucwords(str_replace('_', ' ', $po->status)),
                    'payment_status' => $paymentStatus,
                    'ordered_date' => $po->order_date ? format_date($po->order_date) : format_date(now()),
                    'expected_delivery' => $po->expected_date ? format_date($po->expected_date) : format_date(now()->addDays(3)),
                    'created_by' => $po->creator?->name ?? 'Inventory Manager',
                    'notes' => $po->notes ?? '',
                    'total_ordered' => $totalOrdered,
                    'total_received' => $totalReceived,
                    'total_remaining' => max(0, $totalOrdered - $totalReceived),
                    'items' => $po->items->map(function ($it) {
                        return [
                            'id' => $it->id,
                            'product_id' => $it->product_id,
                            'product_name' => $it->product?->name ?? 'Product SKU #' . $it->product_id,
                            'quantity_ordered' => $it->quantity_ordered,
                            'quantity_received' => $it->quantity_received,
                            'quantity_remaining' => max(0, $it->quantity_ordered - $it->quantity_received),
                            'unit_cost' => (float) $it->unit_cost,
                            'total_cost' => (float) $it->total_cost,
                        ];
                    })->toArray(),
                    'receipts' => $po->goodsReceipts->map(function ($gr) {
                        return [
                            'receipt_number' => $gr->receipt_number,
                            'received_date' => $gr->received_date ? format_date($gr->received_date) . ' ' . format_time($gr->received_date) : '',
                            'notes' => $gr->notes,
                        ];
                    })->toArray(),
                ];
            })->toArray();
        } else {
            $purchaseOrders = [];
        }

        $suppliers = Supplier::where('tenant_id', $tenantId)->get();
        $products = Product::where('tenant_id', $tenantId)->get();

        return view('inventory.purchase-orders', array_merge($ctx, compact('purchaseOrders', 'suppliers', 'products')));
    }

    public function showPurchaseOrder(PurchaseOrder $order)
    {
        $ctx = $this->getContext(request());
        $tenantId = $ctx['currentTenant']['id'];
        if ($order->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized purchase order access.');
        }

        $order->load(['supplier', 'creator', 'branch', 'items.product', 'goodsReceipts', 'supplierBills']);

        $totalOrdered = $order->items->sum('quantity_ordered');
        $totalReceived = $order->items->sum('quantity_received');

        $totalBilled = $order->supplierBills->sum('total_amount');
        $totalPaid = $order->supplierBills->sum('amount_paid');
        if ($totalPaid >= $totalBilled && $totalBilled > 0) {
            $paymentStatus = 'Paid';
        } elseif ($totalPaid > 0) {
            $paymentStatus = 'Partially Paid';
        } elseif ($totalBilled > 0) {
            $paymentStatus = 'Unpaid';
        } else {
            $paymentStatus = 'Unbilled';
        }

        return response()->json([
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status,
            'receiving_status' => ucwords(str_replace('_', ' ', $order->status)),
            'payment_status' => $paymentStatus,
            'supplier' => $order->supplier?->name ?? 'Supplier',
            'branch' => $order->branch?->name ?? 'Main Branch',
            'order_date' => $order->order_date?->format('Y-m-d'),
            'expected_date' => $order->expected_date?->format('Y-m-d'),
            'notes' => $order->notes,
            'total_amount' => (float) $order->total_amount,
            'total_ordered' => $totalOrdered,
            'total_received' => $totalReceived,
            'total_remaining' => max(0, $totalOrdered - $totalReceived),
            'items' => $order->items->map(function ($it) {
                return [
                    'id' => $it->id,
                    'product_id' => $it->product_id,
                    'product_name' => $it->product?->name ?? 'Item #' . $it->product_id,
                    'quantity_ordered' => $it->quantity_ordered,
                    'quantity_received' => $it->quantity_received,
                    'quantity_remaining' => max(0, $it->quantity_ordered - $it->quantity_received),
                    'unit_cost' => (float) $it->unit_cost,
                    'total_cost' => (float) $it->total_cost,
                ];
            }),
            'receipts' => $order->goodsReceipts->map(function ($gr) {
                return [
                    'receipt_number' => $gr->receipt_number,
                    'received_date' => $gr->received_date ? format_date($gr->received_date) . ' ' . format_time($gr->received_date) : '',
                    'notes' => $gr->notes,
                ];
            }),
        ]);
    }

    public function storePurchaseOrder(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'supplier_id' => ['required', \Illuminate\Validation\Rule::exists('suppliers', 'id')->where('tenant_id', $tenantId)],
            'expected_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'order_status' => ['nullable', 'in:draft,pending_approval,ordered'],
            'product_id' => ['nullable', 'array'],
            'product_id.*' => ['nullable', \Illuminate\Validation\Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'quantity' => ['nullable', 'array'],
            'quantity.*' => ['nullable', 'numeric', 'min:1'],
            'unit_cost' => ['nullable', 'array'],
            'unit_cost.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        $orderNumber = 'PO-' . date('Y') . '-' . str_pad(rand(100, 999), 3, '0', STR_PAD_LEFT);
        $initialStatus = $validated['order_status'] ?? 'draft';

        DB::transaction(function () use ($tenantId, $ctx, $validated, $orderNumber, $initialStatus) {
            $productIds = $validated['product_id'] ?? [];
            $quantities = $validated['quantity'] ?? [];
            $unitCosts = $validated['unit_cost'] ?? [];

            $totalAmount = 0.0;
            $itemsData = [];

            if (!empty($productIds)) {
                foreach ($productIds as $idx => $prodId) {
                    $qty = isset($quantities[$idx]) ? max(1, (int) $quantities[$idx]) : 10;
                    $cost = isset($unitCosts[$idx]) ? max(0.01, (float) $unitCosts[$idx]) : 15.0;
                    $lineTotal = round($qty * $cost, 2);
                    $totalAmount += $lineTotal;

                    $itemsData[] = [
                        'product_id' => $prodId,
                        'quantity_ordered' => $qty,
                        'quantity_received' => 0,
                        'unit_cost' => $cost,
                        'total_cost' => $lineTotal,
                    ];
                }
            } else {
                // Default product assortment if not selected
                $availableProducts = Product::where('tenant_id', $tenantId)->take(2)->get();
                foreach ($availableProducts as $prod) {
                    $qty = 12;
                    $cost = $prod->cost_price ?: 15.00;
                    $lineTotal = round($qty * $cost, 2);
                    $totalAmount += $lineTotal;

                    $itemsData[] = [
                        'product_id' => $prod->id,
                        'quantity_ordered' => $qty,
                        'quantity_received' => 0,
                        'unit_cost' => $cost,
                        'total_cost' => $lineTotal,
                    ];
                }
            }

            $po = PurchaseOrder::create([
                'tenant_id' => $tenantId,
                'branch_id' => $ctx['currentBranch']['id'] ?? null,
                'supplier_id' => $validated['supplier_id'],
                'order_number' => $orderNumber,
                'order_date' => now(),
                'expected_date' => $validated['expected_date'],
                'subtotal' => $totalAmount,
                'tax_amount' => 0.00,
                'total_amount' => $totalAmount,
                'status' => $initialStatus,
                'notes' => $validated['notes'] ?? 'Replenishment stock order',
                'created_by' => auth()->id() ?? 1,
            ]);

            foreach ($itemsData as $item) {
                PurchaseOrderItem::create(array_merge($item, ['purchase_order_id' => $po->id]));
            }

            AuditService::log(
                action: 'purchase_order_created',
                entityType: 'PurchaseOrder',
                entityId: $po->id,
                oldValues: null,
                newValues: $po->toArray(),
                tenantId: $tenantId,
                userId: auth()->id()
            );
        });

        return back()->with('success', "Purchase Order {$orderNumber} created with status '{$initialStatus}'.");
    }

    public function updatePurchaseOrder(Request $request, PurchaseOrder $order)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        if ($order->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized purchase order access.');
        }

        if ($order->status !== 'draft') {
            return back()->with('error', "Only draft orders can be directly edited. Current status: {$order->status}");
        }

        $validated = $request->validate([
            'supplier_id' => ['required', \Illuminate\Validation\Rule::exists('suppliers', 'id')->where('tenant_id', $tenantId)],
            'expected_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'product_id' => ['nullable', 'array'],
            'product_id.*' => ['nullable', \Illuminate\Validation\Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'quantity' => ['nullable', 'array'],
            'quantity.*' => ['nullable', 'numeric', 'min:1'],
            'unit_cost' => ['nullable', 'array'],
            'unit_cost.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($order, $validated) {
            $productIds = $validated['product_id'] ?? [];
            $quantities = $validated['quantity'] ?? [];
            $unitCosts = $validated['unit_cost'] ?? [];

            if (!empty($productIds)) {
                $order->items()->delete();
                $totalAmount = 0.0;

                foreach ($productIds as $idx => $prodId) {
                    $qty = isset($quantities[$idx]) ? max(1, (int) $quantities[$idx]) : 1;
                    $cost = isset($unitCosts[$idx]) ? max(0.01, (float) $unitCosts[$idx]) : 10.0;
                    $lineTotal = round($qty * $cost, 2);
                    $totalAmount += $lineTotal;

                    PurchaseOrderItem::create([
                        'purchase_order_id' => $order->id,
                        'product_id' => $prodId,
                        'quantity_ordered' => $qty,
                        'quantity_received' => 0,
                        'unit_cost' => $cost,
                        'total_cost' => $lineTotal,
                    ]);
                }

                $order->subtotal = $totalAmount;
                $order->total_amount = $totalAmount;
            }

            $order->supplier_id = $validated['supplier_id'];
            $order->expected_date = $validated['expected_date'];
            $order->notes = $validated['notes'];
            $order->save();

            AuditService::log(
                action: 'purchase_order_updated',
                entityType: 'PurchaseOrder',
                entityId: $order->id,
                oldValues: null,
                newValues: $order->toArray(),
                tenantId: $order->tenant_id,
                userId: auth()->id()
            );
        });

        return back()->with('success', "Purchase Order {$order->order_number} draft updated.");
    }

    public function updatePurchaseOrderStatus(Request $request, PurchaseOrder $order)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        if ($order->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized purchase order access.');
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:pending_approval,approved,ordered,cancelled,rejected'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $newStatus = $validated['status'];
        $oldStatus = $order->status;

        // Status transition state machine validation
        $validTransitions = [
            'draft' => ['pending_approval', 'approved', 'cancelled'],
            'pending_approval' => ['approved', 'rejected', 'cancelled'],
            'approved' => ['ordered', 'cancelled'],
            'ordered' => ['cancelled'], // Receiving happens through goods receiving
            'partially_received' => ['cancelled'],
            'received' => [],
            'cancelled' => [],
            'rejected' => ['draft'],
        ];

        if (!in_array($newStatus, $validTransitions[$oldStatus] ?? [])) {
            return back()->with('error', "Invalid status transition from '{$oldStatus}' to '{$newStatus}'.");
        }

        $order->status = $newStatus;
        if (!empty($validated['reason'])) {
            $order->notes = ($order->notes ? $order->notes . "\n" : '') . "[Status change to {$newStatus}]: " . $validated['reason'];
        }
        $order->save();

        AuditService::log(
            action: 'purchase_order_status_updated',
            entityType: 'PurchaseOrder',
            entityId: $order->id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $newStatus, 'reason' => $validated['reason'] ?? null],
            tenantId: $order->tenant_id,
            userId: auth()->id()
        );

        return back()->with('success', "Purchase Order {$order->order_number} status updated to " . ucwords(str_replace('_', ' ', $newStatus)) . ".");
    }

    public function receivePurchaseOrder(PurchaseOrder $order, Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        if ($order->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized purchase order access.');
        }

        if (!in_array($order->status, ['ordered', 'partially_received'])) {
            return back()->with('error', "Cannot receive goods for order in status '{$order->status}'. Order must be 'Ordered' or 'Partially Received'.");
        }

        $receivedInputs = $request->input('received_items', []);
        $notes = $request->input('receiving_notes', 'Goods received and inspected at salon receiving dock');

        $receiptNo = 'REC-' . date('Ymd') . '-' . str_pad($order->id, 4, '0', STR_PAD_LEFT) . '-' . rand(10, 99);

        $result = DB::transaction(function () use ($order, $receivedInputs, $receiptNo, $notes) {
            $totalReceivedThisBatch = 0;
            $totalCostThisBatch = 0.0;
            $order->load('items.product');

            foreach ($order->items as $item) {
                $remaining = max(0, $item->quantity_ordered - $item->quantity_received);

                // If specific quantities provided in request, use them; otherwise default to remaining
                if (!empty($receivedInputs) && array_key_exists($item->id, $receivedInputs)) {
                    $qtyNow = min($remaining, max(0, (int) $receivedInputs[$item->id]));
                } elseif (empty($receivedInputs)) {
                    $qtyNow = $remaining;
                } else {
                    $qtyNow = 0;
                }

                if ($qtyNow <= 0) {
                    continue;
                }

                $totalReceivedThisBatch += $qtyNow;
                $lineCost = round($qtyNow * (float) $item->unit_cost, 2);
                $totalCostThisBatch += $lineCost;

                // Update item received quantity
                $item->increment('quantity_received', $qtyNow);

                // Update branch stock
                $branchStock = BranchStock::firstOrCreate(
                    ['tenant_id' => $order->tenant_id, 'branch_id' => $order->branch_id, 'product_id' => $item->product_id],
                    ['current_stock' => 0, 'reserved_stock' => 0, 'alert_threshold' => 5]
                );
                $branchStock->increment('current_stock', $qtyNow);

                // Create stock movement record
                StockMovement::create([
                    'tenant_id' => $order->tenant_id,
                    'branch_id' => $order->branch_id,
                    'product_id' => $item->product_id,
                    'type' => 'purchase_receipt',
                    'quantity' => $qtyNow,
                    'unit_cost' => $item->unit_cost,
                    'reference_type' => 'purchase_order',
                    'reference_id' => $order->id,
                    'notes' => "Goods Receipt #{$receiptNo} (PO #{$order->order_number})",
                    'user_id' => auth()->id() ?? 1,
                ]);
            }

            if ($totalReceivedThisBatch <= 0) {
                return ['success' => false, 'message' => 'No goods quantity was selected or received.'];
            }

            // Create Goods Receipt document
            GoodsReceipt::create([
                'tenant_id' => $order->tenant_id,
                'purchase_order_id' => $order->id,
                'branch_id' => $order->branch_id,
                'receipt_number' => $receiptNo,
                'received_date' => now(),
                'received_by' => auth()->id() ?? 1,
                'notes' => $notes,
            ]);

            // Create SupplierBill and post to Finance Engine
            if ($totalCostThisBatch > 0) {
                $billNo = 'BILL-' . date('Ymd') . '-' . str_pad($order->id, 4, '0', STR_PAD_LEFT) . '-' . rand(10, 99);
                $supplierBill = \App\Models\SupplierBill::create([
                    'tenant_id' => $order->tenant_id,
                    'branch_id' => $order->branch_id,
                    'supplier_id' => $order->supplier_id,
                    'purchase_order_id' => $order->id,
                    'bill_number' => $billNo,
                    'supplier_invoice_number' => 'PO-' . $order->order_number,
                    'bill_date' => now(),
                    'due_date' => now()->addDays(30),
                    'subtotal' => $totalCostThisBatch,
                    'tax_amount' => 0.00,
                    'total_amount' => $totalCostThisBatch,
                    'amount_paid' => 0.00,
                    'balance_amount' => $totalCostThisBatch,
                    'status' => 'UNPAID',
                    'notes' => "Auto-accrued from goods receipt #{$receiptNo} for PO #{$order->order_number}",
                    'created_by' => auth()->id() ?? 1,
                ]);

                try {
                    app(\App\Services\FinancePostingService::class)->postSupplierBill($supplierBill);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("Finance postSupplierBill failed: " . $e->getMessage());
                }
            }

            // Re-evaluate overall order status
            $order->refresh();
            $allReceived = true;
            foreach ($order->items as $it) {
                if ($it->quantity_received < $it->quantity_ordered) {
                    $allReceived = false;
                    break;
                }
            }

            $newStatus = $allReceived ? 'received' : 'partially_received';
            $oldStatus = $order->status;
            $order->update(['status' => $newStatus]);

            AuditService::log(
                action: 'purchase_order_goods_received',
                entityType: 'PurchaseOrder',
                entityId: $order->id,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => $newStatus, 'receipt_number' => $receiptNo, 'units_received' => $totalReceivedThisBatch],
                tenantId: $order->tenant_id,
                userId: auth()->id()
            );

            return [
                'success' => true,
                'message' => "Successfully received {$totalReceivedThisBatch} units for PO #{$order->order_number}. Order status updated to " . ucwords(str_replace('_', ' ', $newStatus)) . ".",
            ];
        });

        if (!$result['success']) {
            return back()->with('error', $result['message']);
        }

        return back()->with('success', $result['message']);
    }

    public function stockTransfers(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $dbTransfers = StockMovement::where('tenant_id', $tenantId)
            ->whereIn('type', ['transfer_out', 'transfer_in'])
            ->with(['product', 'branch', 'user'])
            ->latest()
            ->get();

        if ($dbTransfers->isNotEmpty()) {
            $transfers = $dbTransfers->map(function ($t) {
                return [
                    'id' => $t->id,
                    'transfer_no' => 'TRF-2026-' . str_pad($t->id, 3, '0', STR_PAD_LEFT),
                    'from_branch' => $t->branch?->name ?? 'Main Branch',
                    'to_branch' => 'Secondary Branch',
                    'items_summary' => "{$t->quantity}x " . ($t->product?->name ?? 'Product'),
                    'status' => 'Completed',
                    'requested_by' => $t->user?->name ?? 'Operations Manager',
                    'date' => $t->created_at->format('Y-m-d'),
                ];
            })->toArray();
        } else {
            $transfers = [];
        }

        $products = Product::where('tenant_id', $tenantId)->get();

        return view('inventory.stock-transfers', array_merge($ctx, compact('transfers', 'products')));
    }

    public function storeStockTransfer(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'source_branch_id' => ['required', 'exists:branches,id'],
            'destination_branch_id' => ['required', 'exists:branches,id', 'different:source_branch_id'],
            'product_id' => ['nullable', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'notes' => ['required', 'string', 'max:500'],
        ]);

        $productId = $validated['product_id'] ?? Product::where('tenant_id', $tenantId)->value('id');
        $quantity = $validated['quantity'] ?? 4;

        DB::transaction(function () use ($tenantId, $validated, $productId, $quantity) {
            $product = Product::find($productId);

            // 1. Decrement sender branch stock
            $sourceStock = BranchStock::firstOrCreate(
                ['tenant_id' => $tenantId, 'branch_id' => $validated['source_branch_id'], 'product_id' => $productId],
                ['current_stock' => 0, 'reserved_stock' => 0, 'alert_threshold' => 5]
            );
            $sourceStock->decrement('current_stock', $quantity);

            StockMovement::create([
                'tenant_id' => $tenantId,
                'branch_id' => $validated['source_branch_id'],
                'product_id' => $productId,
                'type' => 'transfer_out',
                'quantity' => -$quantity,
                'unit_cost' => $product?->cost_price ?: 0,
                'reference_type' => 'branch_transfer',
                'notes' => "Transfer to branch #{$validated['destination_branch_id']}: {$validated['notes']}",
                'user_id' => auth()->id() ?? 1,
            ]);

            // 2. Increment destination branch stock
            $destStock = BranchStock::firstOrCreate(
                ['tenant_id' => $tenantId, 'branch_id' => $validated['destination_branch_id'], 'product_id' => $productId],
                ['current_stock' => 0, 'reserved_stock' => 0, 'alert_threshold' => 5]
            );
            $destStock->increment('current_stock', $quantity);

            StockMovement::create([
                'tenant_id' => $tenantId,
                'branch_id' => $validated['destination_branch_id'],
                'product_id' => $productId,
                'type' => 'transfer_in',
                'quantity' => $quantity,
                'unit_cost' => $product?->cost_price ?: 0,
                'reference_type' => 'branch_transfer',
                'notes' => "Transfer from branch #{$validated['source_branch_id']}: {$validated['notes']}",
                'user_id' => auth()->id() ?? 1,
            ]);

            AuditService::log(
                action: 'stock_transferred',
                entityType: 'BranchStock',
                entityId: $sourceStock->id,
                oldValues: ['source_branch' => $validated['source_branch_id']],
                newValues: ['dest_branch' => $validated['destination_branch_id'], 'qty' => $quantity],
                tenantId: $tenantId,
                userId: auth()->id()
            );
        });

        return back()->with('success', 'Inter-branch stock transfer dispatched and recorded.');
    }
}
