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
        // 1. Employee Job Positions (Tenant-Scoped)
        if (!Schema::hasTable('employee_job_positions')) {
            Schema::create('employee_job_positions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('name', 100);
                $table->string('department', 100)->default('General');
                $table->text('description')->nullable();
                $table->string('salary_method', 50)->default('fixed_salary'); // fixed_salary, commission_only, basic_plus_commission
                $table->decimal('default_basic_salary', 12, 2)->default(0.00);
                $table->boolean('commission_enabled')->default(false);
                $table->decimal('default_commission_rate', 5, 2)->default(0.00);
                $table->string('commission_basis', 50)->default('personal_service'); // personal_service, personal_product, branch_sales, fixed_per_service, tiered
                $table->boolean('overtime_eligible')->default(false);
                $table->decimal('overtime_rate_multiplier', 4, 2)->default(1.50);
                $table->string('status', 30)->default('active'); // active, inactive
                $table->timestamps();

                $table->index(['tenant_id', 'department'], 'emp_job_pos_dept_idx');
                $table->index(['tenant_id', 'status'], 'emp_job_pos_status_idx');
            });
        }

        // 2. Add job_position_id to staff table
        if (Schema::hasTable('staff')) {
            Schema::table('staff', function (Blueprint $table) {
                if (!Schema::hasColumn('staff', 'job_position_id')) {
                    $table->foreignId('job_position_id')
                        ->nullable()
                        ->after('job_title')
                        ->constrained('employee_job_positions')
                        ->nullOnDelete();
                }
            });
        }

        // 3. Employee Specific Compensation Policies (Tenant-Scoped, Effective-Dated)
        if (!Schema::hasTable('employee_compensation_policies')) {
            Schema::create('employee_compensation_policies', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
                $table->foreignId('job_position_id')->nullable()->constrained('employee_job_positions')->nullOnDelete();
                $table->string('salary_method', 50)->default('fixed_salary'); // fixed_salary, commission_only, basic_plus_commission
                $table->decimal('basic_salary', 12, 2)->default(0.00);
                $table->boolean('commission_enabled')->default(false);
                $table->decimal('commission_rate', 5, 2)->default(0.00);
                $table->string('commission_basis', 50)->default('personal_service');
                $table->decimal('monthly_allowance', 12, 2)->default(0.00);
                $table->boolean('overtime_eligible')->default(false);
                $table->decimal('overtime_rate', 10, 2)->default(0.00);
                $table->decimal('overtime_multiplier', 4, 2)->default(1.50);
                $table->date('effective_date')->nullable();
                $table->boolean('epf_eligible')->default(true); // Sri Lankan Statutory EPF
                $table->boolean('etf_eligible')->default(true); // Sri Lankan Statutory ETF
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['tenant_id', 'staff_id', 'is_active'], 'emp_comp_pol_staff_idx');
                $table->index(['tenant_id', 'effective_date'], 'emp_comp_pol_date_idx');
            });
        }

        // 4. Augment payroll_items with itemized Sri Lankan statutory & role details
        if (Schema::hasTable('payroll_items')) {
            Schema::table('payroll_items', function (Blueprint $table) {
                if (!Schema::hasColumn('payroll_items', 'job_position_name')) {
                    $table->string('job_position_name', 100)->nullable()->after('staff_id');
                }
                if (!Schema::hasColumn('payroll_items', 'salary_method')) {
                    $table->string('salary_method', 50)->nullable()->after('job_position_name');
                }
                if (!Schema::hasColumn('payroll_items', 'allowances')) {
                    $table->decimal('allowances', 12, 2)->default(0.00)->after('commission_amount');
                }
                if (!Schema::hasColumn('payroll_items', 'overtime_amount')) {
                    $table->decimal('overtime_amount', 12, 2)->default(0.00)->after('allowances');
                }
                if (!Schema::hasColumn('payroll_items', 'gross_salary')) {
                    $table->decimal('gross_salary', 12, 2)->default(0.00)->after('overtime_amount');
                }
                if (!Schema::hasColumn('payroll_items', 'epf_employee_amount')) {
                    $table->decimal('epf_employee_amount', 12, 2)->default(0.00)->after('deductions');
                }
                if (!Schema::hasColumn('payroll_items', 'epf_employer_amount')) {
                    $table->decimal('epf_employer_amount', 12, 2)->default(0.00)->after('epf_employee_amount');
                }
                if (!Schema::hasColumn('payroll_items', 'etf_employer_amount')) {
                    $table->decimal('etf_employer_amount', 12, 2)->default(0.00)->after('epf_employer_amount');
                }
                if (!Schema::hasColumn('payroll_items', 'status')) {
                    $table->string('status', 30)->default('draft')->after('net_salary');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('payroll_items')) {
            Schema::table('payroll_items', function (Blueprint $table) {
                $cols = [
                    'job_position_name', 'salary_method', 'allowances', 'overtime_amount',
                    'gross_salary', 'epf_employee_amount', 'epf_employer_amount',
                    'etf_employer_amount', 'status'
                ];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('payroll_items', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('employee_compensation_policies');

        if (Schema::hasTable('staff') && Schema::hasColumn('staff', 'job_position_id')) {
            Schema::table('staff', function (Blueprint $table) {
                $table->dropForeign(['job_position_id']);
                $table->dropColumn('job_position_id');
            });
        }

        Schema::dropIfExists('employee_job_positions');
    }
};
