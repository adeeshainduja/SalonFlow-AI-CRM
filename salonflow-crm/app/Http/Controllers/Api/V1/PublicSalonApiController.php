<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Package;
use App\Models\Review;
use App\Models\Service;
use App\Models\Staff;
use App\Models\Tenant;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PublicSalonApiController extends Controller
{
    public function __construct(
        protected ReviewService $reviewService
    ) {}

    protected function resolveTenant(string $salonIdentifier): ?Tenant
    {
        if (is_numeric($salonIdentifier)) {
            return Tenant::where('id', (int) $salonIdentifier)->where('status', '!=', 'inactive')->first();
        }
        return Tenant::where('business_name', 'like', "%{$salonIdentifier}%")->where('status', '!=', 'inactive')->first();
    }

    public function getProfile(string $salon): JsonResponse
    {
        $tenant = $this->resolveTenant($salon);
        if (!$tenant) {
            return response()->json(['success' => false, 'error' => 'NOT_FOUND', 'message' => 'Salon not found.'], 404);
        }

        $summary = $this->reviewService->getSalonReputationSummary($tenant->id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $tenant->id,
                'name' => $tenant->business_name,
                'slug' => $tenant->slug ?? Str::slug($tenant->business_name),
                'currency' => $tenant->currency ?? 'LKR',
                'email' => $tenant->email,
                'phone' => $tenant->phone,
                'address' => $tenant->address,
                'rating' => $summary['salon_overall_rating'],
                'total_reviews' => $summary['total_company_reviews'],
            ],
        ]);
    }

    public function getBranches(string $salon): JsonResponse
    {
        $tenant = $this->resolveTenant($salon);
        if (!$tenant) {
            return response()->json(['success' => false, 'error' => 'NOT_FOUND', 'message' => 'Salon not found.'], 404);
        }

        $branches = Branch::where('tenant_id', $tenant->id)
            ->where('status', '!=', 'inactive')
            ->get()
            ->map(fn(Branch $b) => [
                'id' => $b->id,
                'name' => $b->name,
                'address' => $b->address,
                'city' => $b->city,
                'phone' => $b->phone,
                'opening_hours' => '08:30 AM - 08:30 PM',
            ]);

        return response()->json(['success' => true, 'data' => $branches]);
    }

    public function getServices(Request $request, string $salon): JsonResponse
    {
        $tenant = $this->resolveTenant($salon);
        if (!$tenant) {
            return response()->json(['success' => false, 'error' => 'NOT_FOUND', 'message' => 'Salon not found.'], 404);
        }

        $query = Service::where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->with('category');

        if ($request->has('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        $services = $query->paginate($request->input('per_page', 25))->through(function ($s) {
            return [
                'id' => $s->id,
                'name' => $s->name,
                'category' => $s->category?->name ?? 'Specialty Treatment',
                'category_id' => $s->category_id,
                'price' => (float) $s->price,
                'duration_minutes' => $s->duration_minutes ?? 60,
                'description' => $s->description,
            ];
        });

        return response()->json(['success' => true, 'data' => $services]);
    }

    public function getPackages(string $salon): JsonResponse
    {
        $tenant = $this->resolveTenant($salon);
        if (!$tenant) {
            return response()->json(['success' => false, 'error' => 'NOT_FOUND', 'message' => 'Salon not found.'], 404);
        }

        $packages = Package::where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->get()
            ->map(fn($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'price' => (float) $p->price,
                'description' => $p->description,
                'validity_days' => $p->validity_days ?? 30,
            ]);

        return response()->json(['success' => true, 'data' => $packages]);
    }

    public function getStaff(string $salon): JsonResponse
    {
        $tenant = $this->resolveTenant($salon);
        if (!$tenant) {
            return response()->json(['success' => false, 'error' => 'NOT_FOUND', 'message' => 'Salon not found.'], 404);
        }

        $staff = Staff::where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->with(['stylistLevel', 'branches'])
            ->get()
            ->map(function (Staff $st) {
                return [
                    'id' => $st->id,
                    'name' => $st->full_name,
                    'job_title' => $st->job_title ?: 'Stylist',
                    'level' => $st->stylistLevel?->name ?? 'Standard Stylist',
                    'rating' => $st->average_rating ?: 5.0,
                    'reviews_count' => $st->reviews_count,
                    'bio' => $st->bio,
                    'photo_url' => $st->profile_photo,
                    'branches' => $st->branches->pluck('name')->toArray(),
                ];
            });

        return response()->json(['success' => true, 'data' => $staff]);
    }

    public function getReviews(Request $request, string $salon): JsonResponse
    {
        $tenant = $this->resolveTenant($salon);
        if (!$tenant) {
            return response()->json(['success' => false, 'error' => 'NOT_FOUND', 'message' => 'Salon not found.'], 404);
        }

        $reviews = Review::where('tenant_id', $tenant->id)
            ->where('review_type', 'company')
            ->where('moderation_status', 'published')
            ->where('is_public', true)
            ->with('customer')
            ->latest()
            ->paginate($request->input('per_page', 15))
            ->through(function ($r) {
                return [
                    'id' => $r->id,
                    'rating' => (float) $r->rating,
                    'criteria' => $r->criteria_ratings,
                    'review_text' => $r->review_text,
                    'author' => $r->customer ? (substr($r->customer->first_name, 0, 1) . '. ' . $r->customer->last_name) : 'Verified Client',
                    'date' => $r->created_at->format('Y-m-d'),
                    'response' => $r->response_text ? [
                        'text' => $r->response_text,
                        'date' => $r->responded_at?->format('Y-m-d'),
                    ] : null,
                ];
            });

        return response()->json(['success' => true, 'data' => $reviews]);
    }

    public function getStaffReviews(Request $request, string $salon, int $staffId): JsonResponse
    {
        $tenant = $this->resolveTenant($salon);
        if (!$tenant) {
            return response()->json(['success' => false, 'error' => 'NOT_FOUND', 'message' => 'Salon not found.'], 404);
        }

        $staff = Staff::where('tenant_id', $tenant->id)->findOrFail($staffId);

        $summary = $this->reviewService->getStaffReputationSummary($tenant->id, $staffId);

        $reviews = Review::where('tenant_id', $tenant->id)
            ->where('review_type', 'staff')
            ->where('target_staff_id', $staffId)
            ->where('moderation_status', 'published')
            ->where('is_public', true)
            ->with('customer')
            ->latest()
            ->paginate($request->input('per_page', 15))
            ->through(function ($r) {
                return [
                    'id' => $r->id,
                    'rating' => (float) $r->rating,
                    'criteria' => $r->criteria_ratings,
                    'review_text' => $r->review_text,
                    'author' => $r->customer ? (substr($r->customer->first_name, 0, 1) . '. ' . $r->customer->last_name) : 'Verified Client',
                    'date' => $r->created_at->format('Y-m-d'),
                ];
            });

        return response()->json([
            'success' => true,
            'staff' => [
                'id' => $staff->id,
                'name' => $staff->full_name,
                'job_title' => $staff->job_title,
                'average_rating' => $summary['average_rating'],
                'total_reviews' => $summary['total_reviews'],
            ],
            'data' => $reviews,
        ]);
    }

    public function getRatingSummary(string $salon): JsonResponse
    {
        $tenant = $this->resolveTenant($salon);
        if (!$tenant) {
            return response()->json(['success' => false, 'error' => 'NOT_FOUND', 'message' => 'Salon not found.'], 404);
        }

        $summary = $this->reviewService->getSalonReputationSummary($tenant->id);

        return response()->json(['success' => true, 'data' => $summary]);
    }
}
