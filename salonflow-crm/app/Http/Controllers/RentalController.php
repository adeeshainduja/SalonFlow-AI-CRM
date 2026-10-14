<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\RentalTransaction;
use App\Models\RentalVerification;
use App\Models\Tenant;
use App\Services\RentalService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RentalController extends Controller
{
    public function __construct(
        protected RentalService $rentalService = new RentalService()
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

    /**
     * Display Rental Returns and Management View.
     */
    public function index(Request $request)
    {
        $tenant = $this->getActiveTenant($request);
        if (!$tenant) {
            abort(403, 'No active company found.');
        }

        $branchId = session('active_branch_id') ?: Branch::withoutGlobalScopes()->where('tenant_id', $tenant->id)->value('id');
        $statusFilter = $request->query('status', 'all');

        $query = RentalTransaction::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->with(['product', 'customer', 'handoverBy', 'receivedBy', 'posSession']);

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        $rentals = $query->latest('id')->get()->map(function (RentalTransaction $r) {
            $isOverdue = $r->status === 'rented_out' && now()->greaterThan($r->due_date);
            return [
                'id' => $r->id,
                'rental_number' => $r->rental_number,
                'customer_name' => $r->customer?->full_name ?? 'Guest',
                'customer_phone' => $r->customer?->phone ?? '',
                'customer_id' => $r->customer_id,
                'item_name' => $r->product?->name ?? 'Rental Product',
                'sku' => $r->product?->sku ?? '',
                'start_date' => $r->start_date?->format('d/m/Y h:i A'),
                'due_date' => $r->due_date?->format('d/m/Y h:i A'),
                'actual_return_date' => $r->actual_return_date?->format('d/m/Y h:i A'),
                'status' => $isOverdue ? 'overdue' : $r->status,
                'daily_rate' => (float) $r->daily_rate,
                'total_days' => $r->total_days,
                'deposit_amount' => (float) $r->deposit_amount,
                'late_fee' => (float) $r->late_fee,
                'damage_fee' => (float) $r->damage_fee,
                'condition_out' => $r->condition_out,
                'condition_in' => $r->condition_in,
                'handover_by_name' => $r->handoverBy?->name,
                'received_by_name' => $r->receivedBy?->name,
                'session_number' => $r->posSession?->session_number,
                'has_verification' => RentalVerification::withoutGlobalScopes()
                    ->where('tenant_id', $r->tenant_id)
                    ->where('customer_id', $r->customer_id)
                    ->where('status', 'verified')
                    ->exists(),
            ];
        });

        return view('inventory.rentals', [
            'tenant' => $tenant,
            'rentals' => $rentals,
            'statusFilter' => $statusFilter,
        ]);
    }

    /**
     * AJAX: Submit and securely verify customer identity document.
     */
    public function verifyIdentity(Request $request): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        if (!$tenant) {
            return response()->json(['success' => false, 'message' => 'No active company.'], 403);
        }

        $validated = $request->validate([
            'customer_id' => ['required', 'integer'],
            'id_type' => ['required', 'string', 'in:nic,passport,driving_license'],
            'id_number' => ['required', 'string', 'max:50'],
            'id_photo' => ['nullable', 'file', 'image', 'max:5120'], // Max 5MB image
            'rental_transaction_id' => ['nullable', 'integer'],
        ]);

        try {
            $validated['tenant_id'] = $tenant->id;
            $photoFile = $request->file('id_photo');

            $verification = $this->rentalService->verifyCustomerIdentity(
                payload: $validated,
                photoFile: $photoFile,
                verifierUserId: auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => "Customer identity ({$verification->id_type}: {$verification->id_number}) verified securely.",
                'verification' => [
                    'id' => $verification->id,
                    'id_type' => $verification->id_type,
                    'id_number' => $verification->id_number,
                    'status' => $verification->status,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * AJAX: Handover rental product to customer.
     */
    public function handover(Request $request, RentalTransaction $transaction): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        if ($transaction->tenant_id !== $tenant?->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized rental item.'], 403);
        }

        try {
            $updated = $this->rentalService->handoverRental($transaction, auth()->user());

            return response()->json([
                'success' => true,
                'message' => "Item '{$updated->product?->name}' handed over to customer. Status set to Rented Out.",
                'rental' => [
                    'id' => $updated->id,
                    'status' => $updated->status,
                    'handover_by' => $updated->handoverBy?->name,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * AJAX: Process return of rental product.
     */
    public function processReturn(Request $request, RentalTransaction $transaction): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        if ($transaction->tenant_id !== $tenant?->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized rental item.'], 403);
        }

        $validated = $request->validate([
            'condition_in' => ['nullable', 'string', 'max:50'],
            'late_fee' => ['nullable', 'numeric', 'min:0'],
            'damage_fee' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $updated = $this->rentalService->processReturn($transaction, $validated, auth()->user());

            return response()->json([
                'success' => true,
                'message' => "Rental item '{$updated->product?->name}' returned successfully. Inventory availability restored.",
                'rental' => [
                    'id' => $updated->id,
                    'status' => $updated->status,
                    'actual_return_date' => $updated->actual_return_date?->format('d/m/Y h:i A'),
                    'late_fee' => (float) $updated->late_fee,
                    'damage_fee' => (float) $updated->damage_fee,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
