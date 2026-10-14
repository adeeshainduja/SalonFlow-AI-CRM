<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('api_credentials')) {
            Schema::create('api_credentials', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('name');
                $table->string('client_id', 64)->unique();
                $table->string('token_hash', 128)->index();
                $table->json('scopes');
                $table->json('allowed_origins')->nullable();
                $table->unsignedInteger('rate_limit_per_minute')->default(60);
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('api_access_logs')) {
            Schema::create('api_access_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('api_credential_id')->nullable()->constrained('api_credentials')->nullOnDelete();
                $table->string('endpoint');
                $table->string('method', 10);
                $table->string('ip_address', 45);
                $table->string('user_agent')->nullable();
                $table->unsignedSmallInteger('response_code');
                $table->timestamp('created_at')->useCurrent();

                $table->index(['tenant_id', 'created_at'], 'api_logs_tenant_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('api_access_logs');
        Schema::dropIfExists('api_credentials');
    }
};
