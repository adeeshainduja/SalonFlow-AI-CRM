<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Review;
use App\Models\Service;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IntegrationApiController extends Controller
{
    protected function getTenantId(): int
    {
        return TenantContext::getTenantId() ?? 10;
    }

    public function getClients(Request $request): JsonResponse
    {
        $tenantId = $this->getTenantId();

        $query = Customer::where('tenant_id', $tenantId);

        if ($request->has('search')) {
            $s = $request->input('search');
            $query->where(function ($q) use ($s) {
                $q->where('first_name', 'like', "%{$s}%")
                  ->orWhere('last_name', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%");
            });
        }

        $clients = $query->latest()->paginate($request->input('per_page', 25))->through(function ($c) {
            return [
                'id' => $c->id,
                'name' => $c->full_name,
                'first_name' => $c->first_name,
                'last_name' => $c->last_name,
                'email' => $c->email,
                'phone' => $c->phone,
                'city' => $c->city,
                'loyalty_points' => $c->loyalty_points ?? 0,
                'status' => $c->status,
                'created_at' => $c->created_at->toIso8601String(),
            ];
        });

        return response()->json(['success' => true, 'data' => $clients]);
    }

    public function getServices(Request $request): JsonResponse
    {
        $tenantId = $this->getTenantId();

        $services = Service::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->with('category')
            ->paginate($request->input('per_page', 50))
            ->through(function ($s) {
                return [
                    'id' => $s->id,
                    'name' => $s->name,
                    'category' => $s->category?->name,
                    'price' => (float) $s->price,
                    'duration_minutes' => $s->duration_minutes,
                    'is_active' => (bool) $s->is_active,
                ];
            });

        return response()->json(['success' => true, 'data' => $services]);
    }

    public function getAppointments(Request $request): JsonResponse
    {
        $tenantId = $this->getTenantId();

        $query = Appointment::where('tenant_id', $tenantId)
            ->with(['customer', 'services.service', 'services.staff', 'branch']);

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->has('start_date')) {
            $query->whereDate('starts_at', '>=', $request->input('start_date'));
        }
        if ($request->has('end_date')) {
            $query->whereDate('starts_at', '<=', $request->input('end_date'));
        }

        $appointments = $query->latest('starts_at')->paginate($request->input('per_page', 25))->through(function ($a) {
            return [
                'id' => $a->id,
                'appointment_number' => $a->appointment_number,
                'customer' => [
                    'id' => $a->customer_id,
                    'name' => $a->customer?->full_name,
                    'phone' => $a->customer?->phone,
                ],
                'branch' => $a->branch?->name,
                'starts_at' => $a->starts_at?->toIso8601String(),
                'ends_at' => $a->ends_at?->toIso8601String(),
                'status' => $a->status,
                'services' => $a->services->map(fn($s) => [
                    'name' => $s->service?->name,
                    'staff' => $s->staff?->full_name,
                    'price' => (float) $s->price,
                ]),
            ];
        });

        return response()->json(['success' => true, 'data' => $appointments]);
    }

    public function getReviews(Request $request): JsonResponse
    {
        $tenantId = $this->getTenantId();

        $query = Review::where('tenant_id', $tenantId)->with(['customer', 'staff', 'branch']);

        if ($request->has('type')) {
            $query->where('review_type', $request->input('type'));
        }
        if ($request->has('staff_id')) {
            $query->where('target_staff_id', $request->input('staff_id'));
        }
        if ($request->has('moderation_status')) {
            $query->where('moderation_status', $request->input('moderation_status'));
        }

        $reviews = $query->latest()->paginate($request->input('per_page', 25))->through(function ($r) {
            return [
                'id' => $r->id,
                'review_type' => $r->review_type,
                'target' => $r->review_type === 'company' ? 'Company Experience' : ($r->staff?->full_name ?? 'Staff Specialist'),
                'target_staff_id' => $r->target_staff_id,
                'customer_name' => $r->customer?->full_name,
                'rating' => (float) $r->rating,
                'criteria' => $r->criteria_ratings,
                'review_text' => $r->review_text,
                'verification_status' => $r->verification_status,
                'moderation_status' => $r->moderation_status,
                'created_at' => $r->created_at->toIso8601String(),
                'response' => $r->response_text ? [
                    'text' => $r->response_text,
                    'responded_at' => $r->responded_at?->toIso8601String(),
                ] : null,
            ];
        });

        return response()->json(['success' => true, 'data' => $reviews]);
    }
}
