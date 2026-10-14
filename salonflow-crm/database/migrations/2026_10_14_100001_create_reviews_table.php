<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('reviews')) {
            Schema::create('reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->enum('visit_type', ['pos_session', 'appointment', 'sale'])->default('pos_session');
                $table->unsignedBigInteger('visit_id');
                $table->enum('review_type', ['company', 'staff']);
                $table->foreignId('target_staff_id')->nullable()->constrained('staff')->nullOnDelete();
                $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
                $table->decimal('rating', 2, 1); // 1.0 to 5.0
                $table->json('criteria_ratings')->nullable();
                $table->text('review_text')->nullable();
                $table->enum('verification_status', ['verified_service', 'unverified'])->default('verified_service');
                $table->enum('moderation_status', ['published', 'flagged', 'hidden', 'archived'])->default('published');
                $table->boolean('is_public')->default(true);
                $table->text('response_text')->nullable();
                $table->foreignId('response_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('responded_at')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'review_type', 'moderation_status'], 'rev_tenant_type_idx');
                $table->index(['tenant_id', 'target_staff_id', 'moderation_status'], 'rev_staff_idx');
                $table->index(['tenant_id', 'visit_id'], 'rev_visit_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
