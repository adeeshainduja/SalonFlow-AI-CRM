<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Services\ReviewService;
use Illuminate\Http\Request;

class ClientPortalController extends Controller
{
    public function __construct(
        protected ReviewService $reviewService
    ) {}

    public function reviewInvite(string $token)
    {
        $verification = $this->reviewService->verifyInvitationToken($token);

        if (!$verification) {
            return view('booking.review_invalid', [
                'message' => 'This review invitation link is invalid, expired, or has already been used.',
            ]);
        }

        $tenant = Tenant::find($verification['tenant_id']);

        return view('booking.review', [
            'verification' => $verification,
            'eligibility' => $verification['eligibility'],
            'customer' => $verification['customer'],
            'token' => $token,
            'tenant' => $tenant,
        ]);
    }

    public function submitReviewInvite(Request $request, string $token)
    {
        $verification = $this->reviewService->verifyInvitationToken($token);

        if (!$verification) {
            return redirect()->back()->with('error', 'This review invitation is invalid or expired.');
        }

        $validated = $request->validate([
            'company_rating' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'company_criteria' => ['nullable', 'array'],
            'company_review_text' => ['nullable', 'string', 'max:1000'],
            'staff_reviews' => ['nullable', 'array'],
            'staff_reviews.*.staff_id' => ['required', 'integer'],
            'staff_reviews.*.rating' => ['required', 'numeric', 'min:1', 'max:5'],
            'staff_reviews.*.criteria' => ['nullable', 'array'],
            'staff_reviews.*.review_text' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['invitation_token'] = $token;

        try {
            $this->reviewService->submitVisitReviews(
                $verification['tenant_id'],
                $verification['customer']['id'],
                $verification['eligibility']['visit_id'],
                $verification['eligibility']['visit_type'],
                $validated
            );

            return view('booking.review_success', [
                'tenant' => Tenant::find($verification['tenant_id']),
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }
}
