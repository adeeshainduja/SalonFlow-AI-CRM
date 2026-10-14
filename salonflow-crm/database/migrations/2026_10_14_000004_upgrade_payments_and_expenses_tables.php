<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Upgrade payments table
        Schema::table('payments', function (Blueprint $table) {
            // Drop foreign key on sale_id so it can become nullable
            $table->dropForeign(['sale_id']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('sale_id')->nullable()->change();
            $table->foreign('sale_id')->references('id')->on('sales')->nullOnDelete();

            if (!Schema::hasColumn('payments', 'payment_number')) {
                $table->string('payment_number', 50)->nullable()->after('id');
            }
            if (!Schema::hasColumn('payments', 'direction')) {
                $table->enum('direction', ['IN', 'OUT'])->default('IN')->after('tenant_id');
            }
            if (!Schema::hasColumn('payments', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('direction')->constrained('branches')->nullOnDelete();
            }
            if (!Schema::hasColumn('payments', 'finance_account_id')) {
                $table->foreignId('finance_account_id')->nullable()->after('payment_method')->constrained('finance_accounts')->nullOnDelete();
            }
            if (!Schema::hasColumn('payments', 'source_type')) {
                $table->string('source_type', 50)->default('SALE')->after('amount');
            }
            if (!Schema::hasColumn('payments', 'source_id')) {
                $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
            }
            if (!Schema::hasColumn('payments', 'payee_payer')) {
                $table->string('payee_payer', 255)->nullable()->after('transaction_reference');
            }
            if (!Schema::hasColumn('payments', 'status')) {
                $table->string('status', 30)->default('COMPLETED')->after('notes');
            }

            $table->index(['tenant_id', 'direction']);
            $table->index(['tenant_id', 'source_type', 'source_id']);
        });

        // Backfill existing payment_numbers and source_ids for existing records
        $existingPayments = DB::table('payments')->get();
        foreach ($existingPayments as $p) {
            $pNumber = 'PAY-' . str_pad($p->id, 5, '0', STR_PAD_LEFT);
            DB::table('payments')->where('id', $p->id)->update([
                'payment_number' => $pNumber,
                'source_type' => 'SALE',
                'source_id' => $p->sale_id,
                'direction' => 'IN',
                'status' => 'COMPLETED'
            ]);
        }

        // 2. Upgrade expenses table
        Schema::table('expenses', function (Blueprint $table) {
            if (!Schema::hasColumn('expenses', 'title')) {
                $table->string('title', 500)->nullable()->after('expense_category_id');
            }
            if (!Schema::hasColumn('expenses', 'net_amount')) {
                $table->decimal('net_amount', 14, 2)->nullable()->after('title');
            }
            if (!Schema::hasColumn('expenses', 'vat_enabled')) {
                $table->boolean('vat_enabled')->default(false)->after('amount');
            }
            if (!Schema::hasColumn('expenses', 'vat_percentage')) {
                $table->decimal('vat_percentage', 5, 2)->nullable()->after('vat_enabled');
            }
            if (!Schema::hasColumn('expenses', 'vat_amount')) {
                $table->decimal('vat_amount', 14, 2)->default(0.00)->after('vat_percentage');
            }
            if (!Schema::hasColumn('expenses', 'status')) {
                $table->string('status', 30)->default('PAID')->after('vat_amount'); // PAID, UNPAID, PARTIALLY_PAID
            }
            if (!Schema::hasColumn('expenses', 'due_date')) {
                $table->date('due_date')->nullable()->after('expense_date');
            }
            if (!Schema::hasColumn('expenses', 'supplier_id')) {
                $table->foreignId('supplier_id')->nullable()->after('due_date')->constrained('suppliers')->nullOnDelete();
            }
            if (!Schema::hasColumn('expenses', 'reference')) {
                $table->string('reference', 255)->nullable()->after('supplier_id');
            }
            if (!Schema::hasColumn('expenses', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('approved_by')->constrained('users')->nullOnDelete();
            }

            $table->index(['tenant_id', 'status']);
        });

        // Backfill existing expenses
        $existingExpenses = DB::table('expenses')->get();
        foreach ($existingExpenses as $e) {
            DB::table('expenses')->where('id', $e->id)->update([
                'title' => $e->description,
                'net_amount' => $e->amount,
                'status' => 'PAID',
                'due_date' => $e->expense_date
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropForeign(['supplier_id']);
            $table->dropColumn([
                'title', 'net_amount', 'vat_enabled', 'vat_percentage', 
                'vat_amount', 'status', 'due_date', 'supplier_id', 'reference', 'created_by'
            ]);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['finance_account_id']);
            $table->dropForeign(['branch_id']);
            $table->dropColumn([
                'payment_number', 'direction', 'branch_id', 'finance_account_id', 
                'source_type', 'source_id', 'payee_payer', 'status'
            ]);
        });
    }
};
