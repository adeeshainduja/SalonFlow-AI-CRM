<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('review_invitations')) {
            Schema::create('review_invitations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->enum('visit_type', ['pos_session', 'appointment', 'sale'])->default('pos_session');
                $table->unsignedBigInteger('visit_id');
                $table->string('token', 64)->unique();
                $table->timestamp('expires_at');
                $table->timestamp('used_at')->nullable();
                $table->timestamps();

                $table->index(['token', 'expires_at', 'used_at'], 'rev_inv_lookup_idx');
                $table->index(['tenant_id', 'customer_id', 'visit_id'], 'rev_inv_visit_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('review_invitations');
    }
};
