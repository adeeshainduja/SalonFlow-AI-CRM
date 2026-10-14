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
        // 1. POS Active Operational Sessions
        Schema::create('pos_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->foreignId('customer_id')->nullable()->constrained('customers')->onDelete('set null');
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->onDelete('set null');
            $table->foreignId('sale_id')->nullable()->constrained('sales')->onDelete('set null');
            $table->string('session_number', 50)->index();
            $table->string('status', 30)->default('draft')->index(); // draft, confirmed, in_service, ready_for_payment, completed, cancelled
            $table->string('payment_status', 30)->default('unpaid')->index(); // unpaid, paid, voided
            $table->decimal('subtotal', 12, 2)->default(0.00);
            $table->decimal('discount_amount', 12, 2)->default(0.00);
            $table->decimal('tax_amount', 12, 2)->default(0.00);
            $table->decimal('total_amount', 12, 2)->default(0.00);
            $table->text('notes')->nullable();
            $table->unsignedInteger('lock_version')->default(1);
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('cashier_id')->nullable()->constrained('users')->onDelete('set null');
            $table->json('session_metadata')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'branch_id', 'status']);
            $table->index(['tenant_id', 'customer_id']);
        });

        // 2. POS Session Line Items
        Schema::create('pos_session_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pos_session_id')->constrained('pos_sessions')->onDelete('cascade');
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->string('item_type', 30)->index(); // service, package, product, rental
            $table->unsignedBigInteger('item_id')->nullable()->index();
            $table->string('name');
            $table->decimal('quantity', 8, 2)->default(1.00);
            $table->decimal('unit_price', 12, 2)->default(0.00);
            $table->decimal('discount_amount', 12, 2)->default(0.00);
            $table->decimal('tax_rate', 5, 2)->default(0.00);
            $table->decimal('tax_amount', 12, 2)->default(0.00);
            $table->decimal('subtotal', 12, 2)->default(0.00);
            $table->decimal('total_amount', 12, 2)->default(0.00);
            $table->foreignId('staff_id')->nullable()->constrained('staff')->onDelete('set null');
            $table->string('stylist_name')->nullable();
            $table->decimal('stylist_premium', 10, 2)->default(0.00);
            $table->unsignedBigInteger('method_id')->nullable();
            $table->string('method_name')->nullable();
            $table->dateTime('scheduled_start_time')->nullable();
            $table->dateTime('scheduled_end_time')->nullable();
            $table->string('status', 30)->default('pending')->index(); // pending, in_progress, completed, cancelled
            $table->json('options_snapshot')->nullable();
            $table->json('charges_snapshot')->nullable();
            $table->json('rental_metadata')->nullable();
            $table->unsignedBigInteger('package_parent_id')->nullable()->index();
            $table->timestamps();

            $table->index(['pos_session_id', 'status']);
        });

        // 3. Service Tasks Lifecycle & Staff Allocation
        Schema::create('service_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->foreignId('pos_session_id')->constrained('pos_sessions')->onDelete('cascade');
            $table->foreignId('pos_session_item_id')->constrained('pos_session_items')->onDelete('cascade');
            $table->foreignId('customer_id')->nullable()->constrained('customers')->onDelete('set null');
            $table->foreignId('service_id')->constrained('services')->onDelete('cascade');
            $table->foreignId('staff_id')->nullable()->constrained('staff')->onDelete('set null');
            $table->string('task_number', 50)->index();
            $table->string('status', 30)->default('scheduled')->index(); // scheduled, in_progress, completed, cancelled
            $table->dateTime('scheduled_start')->nullable();
            $table->dateTime('scheduled_end')->nullable();
            $table->dateTime('actual_start')->nullable();
            $table->dateTime('actual_end')->nullable();
            $table->integer('duration_minutes')->default(45);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index(['tenant_id', 'branch_id', 'staff_id', 'status']);
            $table->index(['staff_id', 'scheduled_start', 'scheduled_end']);
        });

        // 4. Session Change Logs (Audit Trail)
        Schema::create('session_change_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('pos_session_id')->constrained('pos_sessions')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('action', 50)->index(); // created, item_added, item_removed, status_changed, price_adjusted, cancelled
            $table->text('description');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['pos_session_id', 'created_at']);
        });

        // 5. Rental Transactions Lifecycle
        Schema::create('rental_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->foreignId('pos_session_id')->nullable()->constrained('pos_sessions')->onDelete('set null');
            $table->foreignId('pos_session_item_id')->nullable()->constrained('pos_session_items')->onDelete('set null');
            $table->foreignId('sale_id')->nullable()->constrained('sales')->onDelete('set null');
            $table->foreignId('customer_id')->constrained('customers')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->string('rental_number', 50)->index();
            $table->string('status', 30)->default('reserved')->index(); // reserved, rented_out, overdue, returned, cancelled
            $table->dateTime('start_date');
            $table->dateTime('due_date');
            $table->dateTime('actual_return_date')->nullable();
            $table->decimal('daily_rate', 10, 2);
            $table->integer('total_days')->default(1);
            $table->decimal('deposit_amount', 10, 2)->default(0.00);
            $table->decimal('late_fee', 10, 2)->default(0.00);
            $table->decimal('damage_fee', 10, 2)->default(0.00);
            $table->string('condition_out', 50)->default('Good');
            $table->string('condition_in', 50)->nullable();
            $table->foreignId('handover_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('received_by')->nullable()->constrained('users')->onDelete('set null');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status', 'due_date']);
        });

        // 6. Rental Identity Verifications (Private & Encrypted)
        Schema::create('rental_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('customer_id')->constrained('customers')->onDelete('cascade');
            $table->foreignId('rental_transaction_id')->nullable()->constrained('rental_transactions')->onDelete('set null');
            $table->string('id_type', 30); // nic, passport, driving_license
            $table->string('id_number', 50)->index();
            $table->string('id_photo_path')->nullable();
            $table->boolean('privacy_acknowledged')->default(true);
            $table->foreignId('verified_by')->constrained('users')->onDelete('cascade');
            $table->dateTime('verified_at');
            $table->string('status', 30)->default('verified')->index(); // pending, verified, rejected, expired
            $table->timestamps();

            $table->index(['tenant_id', 'customer_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rental_verifications');
        Schema::dropIfExists('rental_transactions');
        Schema::dropIfExists('session_change_logs');
        Schema::dropIfExists('service_tasks');
        Schema::dropIfExists('pos_session_items');
        Schema::dropIfExists('pos_sessions');
    }
};
