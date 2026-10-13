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
        // 1. Appointments composite indexes for scheduling & dashboard filters
        Schema::table('appointments', function (Blueprint $table) {
            $table->index(['tenant_id', 'branch_id', 'starts_at'], 'idx_appointments_tenant_branch_starts');
            $table->index(['tenant_id', 'status', 'starts_at'], 'idx_appointments_tenant_status_starts');
        });

        // 2. Sales composite indexes for financial aggregations and KPI calculations
        Schema::table('sales', function (Blueprint $table) {
            $table->index(['tenant_id', 'status', 'sale_date'], 'idx_sales_tenant_status_date');
            $table->index(['tenant_id', 'branch_id', 'status', 'sale_date'], 'idx_sales_tenant_branch_status_date');
        });

        // 3. Expenses composite indexes for branch-level financial reporting
        Schema::table('expenses', function (Blueprint $table) {
            $table->index(['tenant_id', 'branch_id', 'expense_date'], 'idx_expenses_tenant_branch_date');
        });

        // 4. Customers index for date range acquisition metrics
        Schema::table('customers', function (Blueprint $table) {
            $table->index(['tenant_id', 'created_at'], 'idx_customers_tenant_created');
        });

        // 5. Sale Items composite indexes for category and revenue analytics
        Schema::table('sale_items', function (Blueprint $table) {
            $table->index(['tenant_id', 'item_type'], 'idx_sale_items_tenant_type');
            $table->index(['tenant_id', 'sale_id'], 'idx_sale_items_tenant_sale');
        });

        // 6. AI Conversations index for channel analytics and reporting
        Schema::table('ai_conversations', function (Blueprint $table) {
            $table->index(['tenant_id', 'channel', 'created_at'], 'idx_ai_conversations_tenant_channel_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex('idx_appointments_tenant_branch_starts');
            $table->dropIndex('idx_appointments_tenant_status_starts');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex('idx_sales_tenant_status_date');
            $table->dropIndex('idx_sales_tenant_branch_status_date');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex('idx_expenses_tenant_branch_date');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex('idx_customers_tenant_created');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropIndex('idx_sale_items_tenant_type');
            $table->dropIndex('idx_sale_items_tenant_sale');
        });

        Schema::table('ai_conversations', function (Blueprint $table) {
            $table->dropIndex('idx_ai_conversations_tenant_channel_date');
        });
    }
};
