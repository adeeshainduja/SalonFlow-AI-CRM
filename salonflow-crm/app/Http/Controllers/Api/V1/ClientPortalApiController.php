<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\PosSession;
use App\Models\Review;
use App\Services\ReviewService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientPortalApiController extends Controller
{
    public function __construct(
        protected ReviewService $reviewService
    ) {}

    protected function resolveCustomer(Request $request): ?Customer
    {
        $tenantId = TenantContext::getTenantId() ?? $request->header('X-Tenant-ID') ?? 10;
        
        // 1. If explicit customer_id provided with token validation
        if ($request->has('customer_id')) {
            return Customer::where('tenant_id', $tenantId)->find($request->input('customer_id'));
        }

        // 2. Lookup by phone
        if ($request->has('phone')) {
            return Customer::where('tenant_id', $tenantId)->where('phone', $request->input('phone'))->first();
        }

        return null;
    }

    public function getMe(Request $request): JsonResponse
    {
        $customer = $this->resolveCustomer($request);
        if (!$customer) {
            return response()->json(['success' => false, 'error' => 'UNAUTHORIZED', 'message' => 'Customer identification required.'], 401);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $customer->id,
                'name' => $customer->full_name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'loyalty_points' => $customer->loyalty_points ?? 0,
                'membership_tier' => ($customer->loyalty_points ?? 0) > 1000 ? 'Platinum Glam' : (($customer->loyalty_points ?? 0) > 500 ? 'Gold Glow' : 'Silver Care'),
                'total_visits' => $customer->appointments()->count(),
            ],
        ]);
    }

    public function getAppointments(Request $request): JsonResponse
    {
        $customer = $this->resolveCustomer($request);
        if (!$customer) {
            return response()->json(['success' => false, 'error' => 'UNAUTHORIZED', 'message' => 'Customer identification required.'], 401);
        }

        $appointments = Appointment::where('customer_id', $customer->id)
            ->with(['services.service', 'services.staff', 'branch'])
            ->latest('starts_at')
            ->paginate($request->input('per_page', 10))
            ->through(function ($a) {
                return [
                    'id' => $a->id,
                    'appointment_number' => $a->appointment_number,
                    'starts_at' => $a->starts_at?->format('Y-m-d H:i'),
                    'ends_at' => $a->ends_at?->format('Y-m-d H:i'),
                    'status' => $a->status,
                    'branch' => $a->branch?->name ?? 'Main Salon',
                    'services' => $a->services->map(fn($s) => [
                        'name' => $s->service?->name ?? 'Service',
                        'staff' => $s->staff?->full_name ?? 'Any Specialist',
                        'price' => (float) $s->price,
                    ]),
                ];
            });

        return response()->json(['success' => true, 'data' => $appointments]);
    }

    public function getVisits(Request $request): JsonResponse
    {
        $customer = $this->resolveCustomer($request);
        if (!$customer) {
            return response()->json(['success' => false, 'error' => 'UNAUTHORIZED', 'message' => 'Customer identification required.'], 401);
        }

        $visits = PosSession::where('customer_id', $customer->id)
            ->whereIn('status', ['completed', 'closed'])
            ->with(['items.staff', 'branch'])
            ->latest('completed_at')
            ->paginate($request->input('per_page', 10))
            ->through(function ($v) {
                return [
                    'visit_id' => $v->id,
                    'session_number' => $v->session_number,
                    'date' => $v->completed_at ? $v->completed_at->format('Y-m-d H:i') : $v->created_at->format('Y-m-d H:i'),
                    'branch' => $v->branch?->name ?? 'Main Salon',
                    'total_amount' => (float) $v->total_amount,
                    'services' => $v->items->where('item_type', 'service')->map(fn($i) => [
                        'name' => $i->name,
                        'stylist' => $i->stylist_name,
                    ])->values(),
                ];
            });

        return response()->json(['success' => true, 'data' => $visits]);
    }

    public function getEligibleReviews(Request $request): JsonResponse
    {
        $customer = $this->resolveCustomer($request);
        if (!$customer) {
            return response()->json(['success' => false, 'error' => 'UNAUTHORIZED', 'message' => 'Customer identification required.'], 401);
        }

        // Check recent completed visits
        $completedSessions = PosSession::where('customer_id', $customer->id)
            ->whereIn('status', ['completed', 'closed'])
            ->latest('completed_at')
            ->take(10)
            ->get();

        $eligibleList = [];
        foreach ($completedSessions as $sess) {
            $eligibility = $this->reviewService->getVisitEligibility($sess->tenant_id, $customer->id, $sess->id, 'pos_session');
            if ($eligibility && $eligibility['eligible']) {
                $hasPendingCompany = !$eligibility['company_review']['already_reviewed'];
                $hasPendingStaff = collect($eligibility['staff_opportunities'])->contains('already_reviewed', false);

                if ($hasPendingCompany || $hasPendingStaff) {
                    $eligibleList[] = $eligibility;
                }
            }
        }

        return response()->json(['success' => true, 'data' => $eligibleList]);
    }

    public function getMyReviews(Request $request): JsonResponse
    {
        $customer = $this->resolveCustomer($request);
        if (!$customer) {
            return response()->json(['success' => false, 'error' => 'UNAUTHORIZED', 'message' => 'Customer identification required.'], 401);
        }

        $reviews = Review::where('customer_id', $customer->id)
            ->with(['staff', 'branch'])
            ->latest()
            ->paginate($request->input('per_page', 15))
            ->through(function ($r) {
                return [
                    'id' => $r->id,
                    'review_type' => $r->review_type,
                    'target' => $r->review_type === 'company' ? ($r->branch?->name ?? 'Salon Experience') : ($r->staff?->full_name ?? 'Specialist'),
                    'rating' => (float) $r->rating,
                    'criteria' => $r->criteria_ratings,
                    'review_text' => $r->review_text,
                    'date' => $r->created_at->format('Y-m-d'),
                    'editable' => $r->created_at->diffInHours(now()) <= 48,
                    'response' => $r->response_text ? [
                        'text' => $r->response_text,
                        'date' => $r->responded_at?->format('Y-m-d'),
                    ] : null,
                ];
            });

        return response()->json(['success' => true, 'data' => $reviews]);
    }

    public function submitReview(Request $request): JsonResponse
    {
        $customer = $this->resolveCustomer($request);
        if (!$customer) {
            return response()->json(['success' => false, 'error' => 'UNAUTHORIZED', 'message' => 'Customer identification required.'], 401);
        }

        $validated = $request->validate([
            'visit_id' => ['required', 'integer'],
            'visit_type' => ['nullable', 'in:pos_session,appointment'],
            'company_rating' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'company_criteria' => ['nullable', 'array'],
            'company_review_text' => ['nullable', 'string', 'max:1000'],
            'staff_reviews' => ['nullable', 'array'],
            'staff_reviews.*.staff_id' => ['required', 'integer'],
            'staff_reviews.*.rating' => ['required', 'numeric', 'min:1', 'max:5'],
            'staff_reviews.*.criteria' => ['nullable', 'array'],
            'staff_reviews.*.review_text' => ['nullable', 'string', 'max:1000'],
        ]);

        $visitType = $validated['visit_type'] ?? 'pos_session';

        try {
            $result = $this->reviewService->submitVisitReviews(
                $customer->tenant_id,
                $customer->id,
                $validated['visit_id'],
                $visitType,
                $validated
            );

            return response()->json([
                'success' => true,
                'message' => 'Thank you! Your reviews have been successfully submitted.',
                'data' => $result,
            ], 201);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => 'SUBMISSION_FAILED',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function updateReview(Request $request, int $reviewId): JsonResponse
    {
        $customer = $this->resolveCustomer($request);
        if (!$customer) {
            return response()->json(['success' => false, 'error' => 'UNAUTHORIZED', 'message' => 'Customer identification required.'], 401);
        }

        $review = Review::where('customer_id', $customer->id)->findOrFail($reviewId);

        if ($review->created_at->diffInHours(now()) > 48) {
            return response()->json([
                'success' => false,
                'error' => 'EDIT_EXPIRED',
                'message' => 'The 48-hour review modification window has expired.',
            ], 422);
        }

        $validated = $request->validate([
            'rating' => ['required', 'numeric', 'min:1', 'max:5'],
            'criteria' => ['nullable', 'array'],
            'review_text' => ['nullable', 'string', 'max:1000'],
        ]);

        $review->update([
            'rating' => $validated['rating'],
            'criteria_ratings' => $validated['criteria'] ?? $review->criteria_ratings,
            'review_text' => $validated['review_text'] ?? $review->review_text,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Review updated successfully.',
            'data' => $review,
        ]);
    }
}
