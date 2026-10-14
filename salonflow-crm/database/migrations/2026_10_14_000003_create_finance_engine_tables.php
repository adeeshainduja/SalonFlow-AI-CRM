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
        // 1. Chart of Finance Accounts (Cash Drawer, Bank Accounts, Clearing, Liabilities, Revenue, Expenses)
        if (!Schema::hasTable('finance_accounts')) {
            Schema::create('finance_accounts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->string('code', 50); // e.g. 1010, 1020, 2010
                $table->string('name', 255); // e.g. "Main Cash Drawer", "Commercial Bank LKR"
                $table->enum('type', ['ASSET', 'LIABILITY', 'EQUITY', 'REVENUE', 'EXPENSE'])->default('ASSET');
                $table->string('sub_type', 100)->nullable(); // e.g. "CASH", "BANK", "ACCOUNTS_RECEIVABLE", "ACCOUNTS_PAYABLE"
                $table->string('currency', 10)->default('LKR');
                $table->string('account_number', 100)->nullable();
                $table->string('bank_name', 100)->nullable();
                $table->decimal('opening_balance', 14, 2)->default(0.00);
                $table->decimal('current_balance', 14, 2)->default(0.00);
                $table->boolean('is_system')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['tenant_id', 'code']);
                $table->index(['tenant_id', 'type', 'is_active']);
                $table->index(['tenant_id', 'branch_id']);
            });
        }

        // 2. Authoritative Double-Entry Financial Journals
        if (!Schema::hasTable('financial_journals')) {
            Schema::create('financial_journals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->string('journal_number', 50);
                $table->string('source_type', 50); // POS_SALE, SUPPLIER_BILL, PAYROLL_RUN, EXPENSE, BANK_TRANSFER, RENTAL
                $table->unsignedBigInteger('source_id')->nullable();
                $table->string('source_reference', 100); // Idempotency reference e.g. POS-SALE-1001
                $table->string('description', 500)->nullable();
                $table->date('transaction_date');
                $table->decimal('total_amount', 14, 2);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['tenant_id', 'source_reference']);
                $table->index(['tenant_id', 'transaction_date']);
                $table->index(['tenant_id', 'source_type', 'source_id']);
            });
        }

        // 3. Double-Entry Journal Lines (Debits and Credits)
        if (!Schema::hasTable('financial_journal_lines')) {
            Schema::create('financial_journal_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('journal_id')->constrained('financial_journals')->cascadeOnDelete();
                $table->foreignId('account_id')->constrained('finance_accounts')->cascadeOnDelete();
                $table->enum('entry_type', ['DEBIT', 'CREDIT']);
                $table->decimal('amount', 14, 2);
                $table->string('description', 255)->nullable();
                $table->timestamps();

                $table->index(['journal_id', 'entry_type']);
                $table->index(['account_id', 'entry_type']);
            });
        }

        // 4. Configurable Payment Methods per Tenant
        if (!Schema::hasTable('payment_methods')) {
            Schema::create('payment_methods', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->string('name', 100); // Cash, Card, Bank Transfer, Cheque
                $table->string('code', 50); // CASH, CARD, BANK_TRANSFER, CHEQUE
                $table->boolean('is_active')->default(true);
                $table->boolean('is_system')->default(false);
                $table->boolean('requires_reference')->default(false);
                $table->boolean('allowed_in_pos')->default(true);
                $table->foreignId('default_account_id')->nullable()->constrained('finance_accounts')->nullOnDelete();
                $table->timestamps();

                $table->index(['tenant_id', 'is_active']);
            });
        }

        // 5. Income Categories (adapted from projectBill)
        if (!Schema::hasTable('income_categories')) {
            Schema::create('income_categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->string('name', 255);
                $table->string('code', 50)->nullable();
                $table->text('description')->nullable();
                $table->boolean('is_system')->default(false);
                $table->string('status', 30)->default('ACTIVE'); // ACTIVE, INACTIVE
                $table->timestamps();

                $table->index(['tenant_id', 'status']);
            });
        }

        // 6. Incomes (adapted from projectBill)
        if (!Schema::hasTable('incomes')) {
            Schema::create('incomes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('category_id')->constrained('income_categories')->cascadeOnDelete();
                $table->string('source_type', 50)->default('DIRECT_INCOME'); // DIRECT_INCOME, POS_SALE, INVOICE_PAYMENT, RENTAL
                $table->unsignedBigInteger('source_id')->nullable();
                $table->unsignedBigInteger('payment_id')->nullable();
                $table->string('title', 500);
                $table->decimal('amount', 14, 2);
                $table->boolean('vat_enabled')->default(false);
                $table->decimal('vat_percentage', 5, 2)->nullable();
                $table->decimal('vat_amount', 14, 2)->default(0.00);
                $table->boolean('sscl_enabled')->default(false);
                $table->decimal('sscl_percentage', 5, 2)->nullable();
                $table->decimal('sscl_amount', 14, 2)->default(0.00);
                $table->decimal('total_amount', 14, 2);
                $table->string('payment_method', 50)->default('Cash');
                $table->string('reference', 255)->nullable();
                $table->date('income_date');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['tenant_id', 'income_date']);
                $table->index(['tenant_id', 'source_type', 'source_id']);
                $table->index(['tenant_id', 'payment_id']);
            });
        }

        // 7. Supplier Bills (Accounts Payable tracking for POs)
        if (!Schema::hasTable('supplier_bills')) {
            Schema::create('supplier_bills', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
                $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
                $table->string('bill_number', 50);
                $table->string('supplier_invoice_number', 100)->nullable();
                $table->date('bill_date');
                $table->date('due_date')->nullable();
                $table->decimal('subtotal', 14, 2)->default(0.00);
                $table->decimal('tax_amount', 14, 2)->default(0.00);
                $table->decimal('total_amount', 14, 2)->default(0.00);
                $table->decimal('amount_paid', 14, 2)->default(0.00);
                $table->decimal('balance_amount', 14, 2)->default(0.00);
                $table->string('status', 30)->default('UNPAID'); // UNPAID, PARTIALLY_PAID, PAID, CANCELLED
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['tenant_id', 'bill_number']);
                $table->index(['tenant_id', 'supplier_id', 'status']);
                $table->index(['tenant_id', 'due_date']);
            });
        }

        // 8. Bank & Cash Transfers
        if (!Schema::hasTable('bank_transfers')) {
            Schema::create('bank_transfers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('from_account_id')->constrained('finance_accounts')->cascadeOnDelete();
                $table->foreignId('to_account_id')->constrained('finance_accounts')->cascadeOnDelete();
                $table->string('transfer_number', 50);
                $table->decimal('amount', 14, 2);
                $table->date('transfer_date');
                $table->string('reference', 255)->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['tenant_id', 'transfer_date']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bank_transfers');
        Schema::dropIfExists('supplier_bills');
        Schema::dropIfExists('incomes');
        Schema::dropIfExists('income_categories');
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('financial_journal_lines');
        Schema::dropIfExists('financial_journals');
        Schema::dropIfExists('finance_accounts');
    }
};
