<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Review;
use App\Models\Staff;
use App\Services\ReviewService;
use App\Services\TenantContext;
use Illuminate\Http\Request;

class ReviewsReputationController extends Controller
{
    public function __construct(
        protected ReviewService $reviewService
    ) {}

    protected function getContext(Request $request): array
    {
        $tenant = TenantContext::getTenant();
        if (!$tenant) {
            $tenantId = session('active_tenant_id') ?? session('impersonated_tenant_id') ?? $request->query('tenant_id');
            if ($tenantId) {
                $tenant = \App\Models\Tenant::find($tenantId);
            }
            if (!$tenant && auth()->check() && !auth()->user()->isSuperAdmin()) {
                $tenant = auth()->user()->tenants()->wherePivot('status', 'active')->first();
            }
            if (!$tenant) {
                $tenant = \App\Models\Tenant::find(10) ?? \App\Models\Tenant::first();
            }
        }

        $currentTenant = [
            'id' => $tenant?->id ?? 10,
            'slug' => $tenant?->name ?? 'ceylon-beauty',
            'name' => $tenant?->business_name ?? 'Ceylon Beauty Spa',
            'currency' => $tenant?->currency ?? 'LKR',
        ];

        $branch = TenantContext::getBranch();
        if (!$branch && $tenant) {
            $branchId = session('active_branch_id');
            $branch = $branchId ? Branch::find($branchId) : Branch::where('tenant_id', $tenant->id)->first();
        }

        $currentBranch = [
            'id' => $branch?->id ?? 1,
            'name' => $branch?->name ?? 'Colombo Flagship',
        ];

        return compact('currentTenant', 'currentBranch');
    }

    public function index(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = is_array($ctx['currentTenant']) ? $ctx['currentTenant']['id'] : $ctx['currentTenant']->id;
        $branchId = $request->query('branch_id');

        // Dynamic Aggregates
        $summary = $this->reviewService->getSalonReputationSummary($tenantId, $branchId ? (int) $branchId : null);

        // Staff Performance Rankings (Calculated exclusively from staff reviews)
        $staffMembers = Staff::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->withCount(['reviews' => fn($q) => $q->where('moderation_status', 'published')])
            ->withAvg(['reviews' => fn($q) => $q->where('moderation_status', 'published')], 'rating')
            ->orderByDesc('reviews_count')
            ->take(5)
            ->get();

        // Review Query with Filters
        $query = Review::where('tenant_id', $tenantId)
            ->with(['customer', 'staff', 'branch', 'responder']);

        if ($request->filled('type') && in_array($request->input('type'), ['company', 'staff'], true)) {
            $query->where('review_type', $request->input('type'));
        }

        if ($request->filled('rating')) {
            $ratingVal = (int) $request->input('rating');
            $query->whereBetween('rating', [$ratingVal - 0.5, $ratingVal + 0.49]);
        }

        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(function ($q) use ($s) {
                $q->where('review_text', 'like', "%{$s}%")
                  ->orWhereHas('customer', fn($c) => $c->where('first_name', 'like', "%{$s}%")->orWhere('last_name', 'like', "%{$s}%"))
                  ->orWhereHas('staff', fn($st) => $st->where('first_name', 'like', "%{$s}%")->orWhere('last_name', 'like', "%{$s}%"));
            });
        }

        if ($request->filled('moderation_status')) {
            $query->where('moderation_status', $request->input('moderation_status'));
        }

        $reviews = $query->latest()->paginate(15);
        $branches = Branch::where('tenant_id', $tenantId)->get();

        return view('marketing.reviews', array_merge($ctx, [
            'summary' => $summary,
            'reviews' => $reviews,
            'staffMembers' => $staffMembers,
            'branches' => $branches,
            'activeType' => $request->query('type', 'all'),
        ]));
    }

    public function respond(Request $request, int $reviewId)
    {
        $ctx = $this->getContext($request);
        $tenantId = is_array($ctx['currentTenant']) ? $ctx['currentTenant']['id'] : $ctx['currentTenant']->id;

        $validated = $request->validate([
            'response_text' => ['required', 'string', 'max:1000'],
        ]);

        $this->reviewService->respondToReview(
            $tenantId,
            $reviewId,
            $validated['response_text'],
            auth()->id() ?? 1
        );

        return redirect()->back()->with('success', 'Management response published successfully.');
    }

    public function moderate(Request $request, int $reviewId)
    {
        $ctx = $this->getContext($request);
        $tenantId = is_array($ctx['currentTenant']) ? $ctx['currentTenant']['id'] : $ctx['currentTenant']->id;

        $validated = $request->validate([
            'status' => ['required', 'in:published,flagged,hidden,archived'],
        ]);

        $this->reviewService->moderateReview(
            $tenantId,
            $reviewId,
            $validated['status'],
            auth()->id() ?? 1
        );

        return redirect()->back()->with('success', "Review moderation status updated to {$validated['status']}.");
    }
}
