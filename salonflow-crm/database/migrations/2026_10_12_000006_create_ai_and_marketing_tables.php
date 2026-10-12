<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 40. ai_agents
        Schema::create('ai_agents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('name');
            $table->string('type', 40); // command_center, receptionist, call_agent, chat_agent
            $table->text('system_prompt')->nullable();
            $table->string('model', 50)->default('gemini-1.5-pro');
            $table->string('status', 30)->default('active'); // active, inactive, maintenance
            $table->json('config')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'type']);
            $table->index(['tenant_id', 'status']);
        });

        // 41. ai_conversations
        Schema::create('ai_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('ai_agent_id')->constrained('ai_agents')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('channel', 30)->default('chat'); // chat, voice_call, sms, web
            $table->string('session_id', 100)->index();
            $table->string('status', 30)->default('active'); // active, completed, transferred_to_human
            $table->text('summary')->nullable();
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'session_id']);
        });

        // 42. ai_messages
        Schema::create('ai_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_conversation_id')->constrained('ai_conversations')->cascadeOnDelete();
            $table->string('sender_type', 30); // user, agent, system, tool
            $table->text('message');
            $table->integer('tokens')->default(0);
            $table->string('audio_url')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['ai_conversation_id', 'created_at']);
        });

        // 43. ai_tool_calls
        Schema::create('ai_tool_calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_conversation_id')->constrained('ai_conversations')->cascadeOnDelete();
            $table->string('tool_name', 100);
            $table->json('arguments')->nullable();
            $table->json('response')->nullable();
            $table->string('execution_status', 30)->default('success'); // success, failed
            $table->dateTime('executed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['ai_conversation_id', 'tool_name']);
        });

        // 44. ai_usage
        Schema::create('ai_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('ai_agent_id')->constrained('ai_agents')->cascadeOnDelete();
            $table->foreignId('ai_conversation_id')->nullable()->constrained('ai_conversations')->nullOnDelete();
            $table->string('usage_type', 40); // tokens, voice_minutes, tool_execution
            $table->decimal('quantity', 12, 2);
            $table->decimal('estimated_cost', 10, 4)->default(0.0000);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tenant_id', 'usage_type']);
        });

        // 45. campaigns
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name');
            $table->string('channel', 30); // email, sms, whatsapp
            $table->string('subject')->nullable();
            $table->text('content');
            $table->json('target_audience')->nullable();
            $table->dateTime('scheduled_at')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->string('status', 30)->default('draft'); // draft, scheduled, processing, sent, cancelled
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
        });

        // 46. campaign_deliveries
        Schema::create('campaign_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('campaigns')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('recipient');
            $table->string('status', 30)->default('queued'); // queued, sent, delivered, opened, clicked, failed
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('opened_at')->nullable();
            $table->dateTime('clicked_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['campaign_id', 'status']);
        });

        // 47. offers
        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 50);
            $table->string('discount_type', 30); // percentage, fixed
            $table->decimal('discount_value', 10, 2);
            $table->decimal('min_spend', 10, 2)->default(0.00);
            $table->decimal('max_discount', 10, 2)->nullable();
            $table->dateTime('valid_from');
            $table->dateTime('valid_until');
            $table->integer('usage_limit')->nullable();
            $table->integer('times_used')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'code']);
            $table->index(['tenant_id', 'is_active']);
        });

        // 48. loyalty_movements
        Schema::create('loyalty_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->integer('points'); // positive for earn, negative for redeem
            $table->string('type', 30); // earn, redeem, expire, adjust
            $table->integer('balance_after');
            $table->string('reference_type', 50)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tenant_id', 'customer_id']);
        });

        // 49. membership_plans (Salon customer loyalty/treatment packages - NOT SaaS plans)
        Schema::create('membership_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->integer('duration_days')->default(30);
            $table->text('benefits_summary')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'is_active']);
        });

        // 50. customer_memberships (Customer salon memberships)
        Schema::create('customer_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('membership_plan_id')->constrained('membership_plans')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('price_paid', 10, 2);
            $table->string('status', 30)->default('active'); // active, expired, cancelled
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'customer_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_memberships');
        Schema::dropIfExists('membership_plans');
        Schema::dropIfExists('loyalty_movements');
        Schema::dropIfExists('offers');
        Schema::dropIfExists('campaign_deliveries');
        Schema::dropIfExists('campaigns');
        Schema::dropIfExists('ai_usage');
        Schema::dropIfExists('ai_tool_calls');
        Schema::dropIfExists('ai_messages');
        Schema::dropIfExists('ai_conversations');
        Schema::dropIfExists('ai_agents');
    }
};
