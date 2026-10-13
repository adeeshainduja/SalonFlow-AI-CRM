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
        if (Schema::hasTable('staff')) {
            Schema::table('staff', function (Blueprint $table) {
                if (!Schema::hasColumn('staff', 'employee_code')) {
                    $table->string('employee_code', 50)->nullable()->after('last_name');
                }
                if (!Schema::hasColumn('staff', 'address')) {
                    $table->string('address', 255)->nullable()->after('phone');
                }
                if (!Schema::hasColumn('staff', 'profile_photo')) {
                    $table->string('profile_photo', 255)->nullable()->after('address');
                }
                if (!Schema::hasColumn('staff', 'employment_type')) {
                    $table->string('employment_type', 50)->nullable()->default('Full-Time')->after('job_title');
                }
                if (!Schema::hasColumn('staff', 'joining_date')) {
                    $table->date('joining_date')->nullable()->after('employment_type');
                }
                if (!Schema::hasColumn('staff', 'working_status')) {
                    $table->string('working_status', 50)->nullable()->default('Active')->after('is_active');
                }
                if (!Schema::hasColumn('staff', 'commission_type')) {
                    $table->string('commission_type', 30)->nullable()->default('percentage')->after('individual_premium');
                }
                if (!Schema::hasColumn('staff', 'commission_rate')) {
                    $table->decimal('commission_rate', 5, 2)->nullable()->default(30.00)->after('commission_type');
                }
                if (!Schema::hasColumn('staff', 'commission_amount')) {
                    $table->decimal('commission_amount', 10, 2)->nullable()->default(0.00)->after('commission_rate');
                }
            });
        }

        if (Schema::hasTable('staff_services')) {
            Schema::table('staff_services', function (Blueprint $table) {
                if (!Schema::hasColumn('staff_services', 'custom_premium')) {
                    $table->decimal('custom_premium', 10, 2)->nullable()->after('custom_price');
                }
            });
        }

        if (Schema::hasTable('staff_schedules')) {
            Schema::table('staff_schedules', function (Blueprint $table) {
                if (!Schema::hasColumn('staff_schedules', 'break_start')) {
                    $table->time('break_start')->nullable()->after('end_time');
                }
                if (!Schema::hasColumn('staff_schedules', 'break_end')) {
                    $table->time('break_end')->nullable()->after('break_start');
                }
                if (!Schema::hasColumn('staff_schedules', 'break_minutes')) {
                    $table->unsignedSmallInteger('break_minutes')->nullable()->default(0)->after('break_end');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('staff_schedules')) {
            Schema::table('staff_schedules', function (Blueprint $table) {
                if (Schema::hasColumn('staff_schedules', 'break_minutes')) {
                    $table->dropColumn('break_minutes');
                }
                if (Schema::hasColumn('staff_schedules', 'break_end')) {
                    $table->dropColumn('break_end');
                }
                if (Schema::hasColumn('staff_schedules', 'break_start')) {
                    $table->dropColumn('break_start');
                }
            });
        }

        if (Schema::hasTable('staff_services')) {
            Schema::table('staff_services', function (Blueprint $table) {
                if (Schema::hasColumn('staff_services', 'custom_premium')) {
                    $table->dropColumn('custom_premium');
                }
            });
        }

        if (Schema::hasTable('staff')) {
            Schema::table('staff', function (Blueprint $table) {
                $cols = ['commission_amount', 'commission_rate', 'commission_type', 'working_status', 'joining_date', 'employment_type', 'profile_photo', 'address', 'employee_code'];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('staff', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
