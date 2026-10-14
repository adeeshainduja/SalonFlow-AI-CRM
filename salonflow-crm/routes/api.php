<?php

use App\Http\Controllers\Api\V1\ClientPortalApiController;
use App\Http\Controllers\Api\V1\IntegrationApiController;
use App\Http\Controllers\Api\V1\PublicSalonApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| SalonFlow CRM REST API Routes (Version 1)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // 1. Public Salon Catalog & Reviews (No Auth, Slug/Tenant scoped)
    Route::prefix('public/salons/{salon}')->group(function () {
        Route::get('profile', [PublicSalonApiController::class, 'getProfile']);
        Route::get('branches', [PublicSalonApiController::class, 'getBranches']);
        Route::get('services', [PublicSalonApiController::class, 'getServices']);
        Route::get('packages', [PublicSalonApiController::class, 'getPackages']);
        Route::get('staff', [PublicSalonApiController::class, 'getStaff']);
        Route::get('reviews', [PublicSalonApiController::class, 'getReviews']);
        Route::get('staff/{staff}/reviews', [PublicSalonApiController::class, 'getStaffReviews']);
        Route::get('rating-summary', [PublicSalonApiController::class, 'getRatingSummary']);
    });

    // 2. Client Portal API Endpoints (Customer-scoped)
    Route::prefix('client')->group(function () {
        Route::get('me', [ClientPortalApiController::class, 'getMe']);
        Route::get('appointments', [ClientPortalApiController::class, 'getAppointments']);
        Route::get('visits', [ClientPortalApiController::class, 'getVisits']);
        Route::get('reviews/eligible', [ClientPortalApiController::class, 'getEligibleReviews']);
        Route::get('reviews', [ClientPortalApiController::class, 'getMyReviews']);
        Route::post('reviews', [ClientPortalApiController::class, 'submitReview']);
        Route::patch('reviews/{review}', [ClientPortalApiController::class, 'updateReview']);
    });

    // 3. Authorized Third-Party Business Integrations (Bearer Key + Scopes)
    Route::prefix('integrations')->middleware('auth.integration')->group(function () {
        Route::get('clients', [IntegrationApiController::class, 'getClients']);
        Route::get('services', [IntegrationApiController::class, 'getServices']);
        Route::get('appointments', [IntegrationApiController::class, 'getAppointments']);
        Route::get('reviews', [IntegrationApiController::class, 'getReviews']);
    });
});
