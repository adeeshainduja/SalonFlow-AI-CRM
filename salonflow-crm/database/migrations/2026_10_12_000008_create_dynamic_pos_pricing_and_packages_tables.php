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
        // 1. stylist_levels
        if (!Schema::hasTable('stylist_levels')) {
            Schema::create('stylist_levels', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('name', 100);
                $table->string('code', 50)->nullable();
                $table->decimal('default_premium', 10, 2)->default(0.00);
                $table->text('description')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['tenant_id', 'is_active']);
            });
        }

        // Add stylist_level_id & individual_premium to staff
        if (Schema::hasTable('staff')) {
            Schema::table('staff', function (Blueprint $table) {
                if (!Schema::hasColumn('staff', 'stylist_level_id')) {
                    $table->foreignId('stylist_level_id')->nullable()->after('job_title')->constrained('stylist_levels')->nullOnDelete();
                }
                if (!Schema::hasColumn('staff', 'individual_premium')) {
                    $table->decimal('individual_premium', 10, 2)->default(0.00)->after('stylist_level_id');
                }
            });
        }

        // 2. service_methods
        if (!Schema::hasTable('service_methods')) {
            Schema::create('service_methods', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
                $table->string('name');
                $table->decimal('price', 10, 2)->default(0.00);
                $table->unsignedSmallInteger('duration_minutes')->default(30);
                $table->text('description')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['tenant_id', 'service_id', 'is_active']);
            });
        }

        // 3. service_option_groups
        if (!Schema::hasTable('service_option_groups')) {
            Schema::create('service_option_groups', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('service_id')->nullable()->constrained('services')->cascadeOnDelete();
                $table->string('name');
                $table->boolean('is_required')->default(false);
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['tenant_id', 'service_id', 'is_active']);
            });
        }

        // 4. service_option_values
        if (!Schema::hasTable('service_option_values')) {
            Schema::create('service_option_values', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('group_id')->constrained('service_option_groups')->cascadeOnDelete();
                $table->string('name');
                $table->decimal('price_adjustment', 10, 2)->default(0.00);
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['tenant_id', 'group_id', 'is_active']);
            });
        }

        // 5. service_price_rules
        if (!Schema::hasTable('service_price_rules')) {
            Schema::create('service_price_rules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
                $table->foreignId('service_method_id')->nullable()->constrained('service_methods')->cascadeOnDelete();
                $table->foreignId('stylist_level_id')->nullable()->constrained('stylist_levels')->cascadeOnDelete();
                $table->foreignId('staff_id')->nullable()->constrained('staff')->cascadeOnDelete();
                $table->decimal('price_override', 10, 2)->nullable();
                $table->decimal('premium_override', 10, 2)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['tenant_id', 'service_id', 'is_active']);
            });
        }

        // 6. packages
        if (!Schema::hasTable('packages')) {
            Schema::create('packages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('name');
                $table->string('type', 30)->default('bundle'); // bundle, prepaid
                $table->decimal('price', 10, 2)->default(0.00);
                $table->integer('sessions_count')->default(1);
                $table->integer('validity_days')->default(90);
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['tenant_id', 'type', 'is_active']);
            });
        }

        // 7. package_items
        if (!Schema::hasTable('package_items')) {
            Schema::create('package_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
                $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
                $table->integer('quantity')->default(1);
                $table->timestamps();

                $table->index(['tenant_id', 'package_id']);
            });
        }

        // 8. customer_packages
        if (!Schema::hasTable('customer_packages')) {
            Schema::create('customer_packages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
                $table->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete();
                $table->integer('total_sessions')->default(1);
                $table->integer('used_sessions')->default(0);
                $table->integer('remaining_sessions')->default(1);
                $table->date('expires_at')->nullable();
                $table->string('status', 30)->default('active'); // active, fully_redeemed, expired, cancelled
                $table->timestamps();

                $table->index(['tenant_id', 'customer_id', 'status']);
            });
        }

        // 9. package_redemptions
        if (!Schema::hasTable('package_redemptions')) {
            Schema::create('package_redemptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('customer_package_id')->constrained('customer_packages')->cascadeOnDelete();
                $table->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete();
                $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
                $table->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
                $table->dateTime('redeemed_at');
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'customer_package_id']);
            });
        }

        // 10. sale_item_options
        if (!Schema::hasTable('sale_item_options')) {
            Schema::create('sale_item_options', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('sale_item_id')->constrained('sale_items')->cascadeOnDelete();
                $table->string('group_name');
                $table->string('option_name');
                $table->decimal('price_adjustment', 10, 2)->default(0.00);
                $table->timestamps();

                $table->index(['tenant_id', 'sale_item_id']);
            });
        }

        // 11. sale_item_charges
        if (!Schema::hasTable('sale_item_charges')) {
            Schema::create('sale_item_charges', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('sale_item_id')->constrained('sale_items')->cascadeOnDelete();
                $table->string('description');
                $table->decimal('amount', 10, 2)->default(0.00);
                $table->decimal('quantity', 10, 2)->default(1.00);
                $table->decimal('total_amount', 10, 2)->default(0.00);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['tenant_id', 'sale_item_id']);
            });
        }

        // 12. Add snapshot columns to sale_items
        if (Schema::hasTable('sale_items')) {
            Schema::table('sale_items', function (Blueprint $table) {
                if (!Schema::hasColumn('sale_items', 'tenant_id')) {
                    $table->foreignId('tenant_id')->nullable()->after('sale_id')->constrained('tenants')->cascadeOnDelete();
                }
                if (!Schema::hasColumn('sale_items', 'method_name')) {
                    $table->string('method_name')->nullable()->after('name');
                }
                if (!Schema::hasColumn('sale_items', 'stylist_name')) {
                    $table->string('stylist_name')->nullable()->after('method_name');
                }
                if (!Schema::hasColumn('sale_items', 'stylist_premium')) {
                    $table->decimal('stylist_premium', 10, 2)->default(0.00)->after('stylist_name');
                }
                if (!Schema::hasColumn('sale_items', 'snapshot_details')) {
                    $table->json('snapshot_details')->nullable()->after('total_amount');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_item_charges');
        Schema::dropIfExists('sale_item_options');
        Schema::dropIfExists('package_redemptions');
        Schema::dropIfExists('customer_packages');
        Schema::dropIfExists('package_items');
        Schema::dropIfExists('packages');
        Schema::dropIfExists('service_price_rules');
        Schema::dropIfExists('service_option_values');
        Schema::dropIfExists('service_option_groups');
        Schema::dropIfExists('service_methods');

        if (Schema::hasTable('staff')) {
            Schema::table('staff', function (Blueprint $table) {
                if (Schema::hasColumn('staff', 'stylist_level_id')) {
                    $table->dropForeign(['stylist_level_id']);
                    $table->dropColumn('stylist_level_id');
                }
                if (Schema::hasColumn('staff', 'individual_premium')) {
                    $table->dropColumn('individual_premium');
                }
            });
        }

        Schema::dropIfExists('stylist_levels');
    }
};
