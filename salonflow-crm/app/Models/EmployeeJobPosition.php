<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * App\Models\EmployeeJobPosition
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $name
 * @property string $department
 * @property string|null $description
 * @property string $salary_method
 * @property float $default_basic_salary
 * @property bool $commission_enabled
 * @property float $default_commission_rate
 * @property string $commission_basis
 * @property bool $overtime_eligible
 * @property float $overtime_rate_multiplier
 * @property string $status
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 *
 * @property-read \App\Models\Tenant $tenant
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Staff> $staff
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\EmployeeCompensationPolicy> $compensationPolicies
 */
class EmployeeJobPosition extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'employee_job_positions';

    protected $fillable = [
        'tenant_id',
        'name',
        'department',
        'description',
        'salary_method',
        'default_basic_salary',
        'commission_enabled',
        'default_commission_rate',
        'commission_basis',
        'overtime_eligible',
        'overtime_rate_multiplier',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'default_basic_salary' => 'decimal:2',
            'commission_enabled' => 'boolean',
            'default_commission_rate' => 'decimal:2',
            'overtime_eligible' => 'boolean',
            'overtime_rate_multiplier' => 'decimal:2',
        ];
    }

    public function staff(): HasMany
    {
        return $this->hasMany(Staff::class, 'job_position_id');
    }

    public function compensationPolicies(): HasMany
    {
        return $this->hasMany(EmployeeCompensationPolicy::class, 'job_position_id');
    }

    /**
     * Standard curated industry job position templates for Sri Lankan Salons & Spas
     */
    public static function getTemplates(): array
    {
        return [
            // Management
            [
                'name' => 'Salon Owner',
                'department' => 'Management',
                'description' => 'Principal salon proprietor with operational oversight.',
                'salary_method' => 'fixed_salary',
                'default_basic_salary' => 250000.00,
                'commission_enabled' => true,
                'default_commission_rate' => 10.00,
                'commission_basis' => 'branch_sales',
                'overtime_eligible' => false,
                'overtime_rate_multiplier' => 1.00,
            ],
            [
                'name' => 'General Manager',
                'department' => 'Management',
                'description' => 'Executive director responsible for all branches and staff.',
                'salary_method' => 'basic_plus_commission',
                'default_basic_salary' => 200000.00,
                'commission_enabled' => true,
                'default_commission_rate' => 5.00,
                'commission_basis' => 'branch_sales',
                'overtime_eligible' => false,
                'overtime_rate_multiplier' => 1.00,
            ],
            [
                'name' => 'Branch Manager',
                'department' => 'Management',
                'description' => 'Supervises salon branch operations, targets, and roster.',
                'salary_method' => 'basic_plus_commission',
                'default_basic_salary' => 200000.00,
                'commission_enabled' => true,
                'default_commission_rate' => 5.00,
                'commission_basis' => 'branch_sales',
                'overtime_eligible' => true,
                'overtime_rate_multiplier' => 1.50,
            ],
            [
                'name' => 'Floor Manager / Supervisor',
                'department' => 'Management',
                'description' => 'Floor leadership ensuring client service standards and workflow.',
                'salary_method' => 'basic_plus_commission',
                'default_basic_salary' => 140000.00,
                'commission_enabled' => true,
                'default_commission_rate' => 10.00,
                'commission_basis' => 'branch_sales',
                'overtime_eligible' => true,
                'overtime_rate_multiplier' => 1.50,
            ],

            // Front Office
            [
                'name' => 'Receptionist',
                'department' => 'Front Office',
                'description' => 'Front desk reception, appointments, client greetings, and phone scheduling.',
                'salary_method' => 'basic_plus_commission',
                'default_basic_salary' => 100000.00,
                'commission_enabled' => true,
                'default_commission_rate' => 10.00,
                'commission_basis' => 'personal_product',
                'overtime_eligible' => true,
                'overtime_rate_multiplier' => 1.50,
            ],
            [
                'name' => 'Cashier',
                'department' => 'Front Office',
                'description' => 'POS billing, invoice issuing, cash settlement, and card payment handling.',
                'salary_method' => 'fixed_salary',
                'default_basic_salary' => 100000.00,
                'commission_enabled' => true,
                'default_commission_rate' => 5.00,
                'commission_basis' => 'personal_product',
                'overtime_eligible' => true,
                'overtime_rate_multiplier' => 1.50,
            ],

            // Hair Services
            [
                'name' => 'Master Hair Stylist',
                'department' => 'Hair Services',
                'description' => 'Premier hair stylist specializing in advanced cuts, styling, and transformations.',
                'salary_method' => 'basic_plus_commission',
                'default_basic_salary' => 150000.00,
                'commission_enabled' => true,
                'default_commission_rate' => 40.00,
                'commission_basis' => 'personal_service',
                'overtime_eligible' => true,
                'overtime_rate_multiplier' => 1.50,
            ],
            [
                'name' => 'Senior Hair Stylist',
                'department' => 'Hair Services',
                'description' => 'Experienced hair artist handling cutting, styling, and chemical treatments.',
                'salary_method' => 'basic_plus_commission',
                'default_basic_salary' => 100000.00,
                'commission_enabled' => true,
                'default_commission_rate' => 35.00,
                'commission_basis' => 'personal_service',
                'overtime_eligible' => true,
                'overtime_rate_multiplier' => 1.50,
            ],
            [
                'name' => 'Junior Hair Stylist',
                'department' => 'Hair Services',
                'description' => 'Developing stylist handling standard haircuts, blowouts, and washes.',
                'salary_method' => 'basic_plus_commission',
                'default_basic_salary' => 100000.00,
                'commission_enabled' => true,
                'default_commission_rate' => 25.00,
                'commission_basis' => 'personal_service',
                'overtime_eligible' => true,
                'overtime_rate_multiplier' => 1.50,
            ],
            [
                'name' => 'Hair Colourist',
                'department' => 'Hair Services',
                'description' => 'Specialist in balayage, highlights, tinting, bleaching, and color correction.',
                'salary_method' => 'basic_plus_commission',
                'default_basic_salary' => 120000.00,
                'commission_enabled' => true,
                'default_commission_rate' => 35.00,
                'commission_basis' => 'personal_service',
                'overtime_eligible' => true,
                'overtime_rate_multiplier' => 1.50,
            ],
            [
                'name' => 'Hair Assistant',
                'department' => 'Hair Services',
                'description' => 'Assists senior stylists with shampooing, head baths, and workstation prep.',
                'salary_method' => 'fixed_salary',
                'default_basic_salary' => 70000.00,
                'commission_enabled' => true,
                'default_commission_rate' => 10.00,
                'commission_basis' => 'personal_service',
                'overtime_eligible' => true,
                'overtime_rate_multiplier' => 1.50,
            ],
            [
                'name' => 'Barber',
                'department' => 'Hair Services',
                'description' => 'Men grooming expert specializing in fades, beard styling, and hot towel shaves.',
                'salary_method' => 'basic_plus_commission',
                'default_basic_salary' => 100000.00,
                'commission_enabled' => true,
                'default_commission_rate' => 35.00,
                'commission_basis' => 'personal_service',
                'overtime_eligible' => true,
                'overtime_rate_multiplier' => 1.50,
            ],

            // Beauty & Spa
            [
                'name' => 'Beautician',
                'department' => 'Beauty & Spa',
                'description' => 'Skincare professional providing facials, waxing, and beauty care treatments.',
                'salary_method' => 'basic_plus_commission',
                'default_basic_salary' => 100000.00,
                'commission_enabled' => true,
                'default_commission_rate' => 30.00,
                'commission_basis' => 'personal_service',
                'overtime_eligible' => true,
                'overtime_rate_multiplier' => 1.50,
            ],
            [
                'name' => 'Spa Therapist',
                'department' => 'Beauty & Spa',
                'description' => 'Holistic spa specialist delivering scrubs, hydrotherapy, and wellness rituals.',
                'salary_method' => 'basic_plus_commission',
                'default_basic_salary' => 110000.00,
                'commission_enabled' => true,
                'default_commission_rate' => 30.00,
                'commission_basis' => 'personal_service',
                'overtime_eligible' => true,
                'overtime_rate_multiplier' => 1.50,
            ],
            [
                'name' => 'Massage Therapist',
                'department' => 'Beauty & Spa',
                'description' => 'Certified massage practitioner in deep tissue, aromatherapy, and reflexology.',
                'salary_method' => 'basic_plus_commission',
                'default_basic_salary' => 110000.00,
                'commission_enabled' => true,
                'default_commission_rate' => 35.00,
                'commission_basis' => 'personal_service',
                'overtime_eligible' => true,
                'overtime_rate_multiplier' => 1.50,
            ],
            [
                'name' => 'Nail Technician',
                'department' => 'Beauty & Spa',
                'description' => 'Nail artist performing manicures, pedicures, acrylics, gel extensions, and nail art.',
                'salary_method' => 'basic_plus_commission',
                'default_basic_salary' => 100000.00,
                'commission_enabled' => true,
                'default_commission_rate' => 30.00,
                'commission_basis' => 'personal_service',
                'overtime_eligible' => true,
                'overtime_rate_multiplier' => 1.50,
            ],
            [
                'name' => 'Makeup Artist',
                'department' => 'Beauty & Spa',
                'description' => 'Specializes in bridal dressing, event makeup, and photographic cosmetic art.',
                'salary_method' => 'basic_plus_commission',
                'default_basic_salary' => 120000.00,
                'commission_enabled' => true,
                'default_commission_rate' => 35.00,
                'commission_basis' => 'personal_service',
                'overtime_eligible' => true,
                'overtime_rate_multiplier' => 1.50,
            ],
            [
                'name' => 'Lash & Brow Technician',
                'department' => 'Beauty & Spa',
                'description' => 'Expert in lash extensions, lash lifting, microblading, and brow threading.',
                'salary_method' => 'basic_plus_commission',
                'default_basic_salary' => 100000.00,
                'commission_enabled' => true,
                'default_commission_rate' => 30.00,
                'commission_basis' => 'personal_service',
                'overtime_eligible' => true,
                'overtime_rate_multiplier' => 1.50,
            ],

            // Administration
            [
                'name' => 'Accountant',
                'department' => 'Administration',
                'description' => 'Manages financial records, cash flow, tax returns, and supplier audits.',
                'salary_method' => 'fixed_salary',
                'default_basic_salary' => 130000.00,
                'commission_enabled' => false,
                'default_commission_rate' => 0.00,
                'commission_basis' => 'personal_service',
                'overtime_eligible' => false,
                'overtime_rate_multiplier' => 1.00,
            ],
            [
                'name' => 'Inventory Manager',
                'department' => 'Administration',
                'description' => 'Controls product stock, warehouse replenishment, and retail inventory.',
                'salary_method' => 'fixed_salary',
                'default_basic_salary' => 100000.00,
                'commission_enabled' => true,
                'default_commission_rate' => 5.00,
                'commission_basis' => 'personal_product',
                'overtime_eligible' => true,
                'overtime_rate_multiplier' => 1.50,
            ],
            [
                'name' => 'Marketing Executive',
                'department' => 'Administration',
                'description' => 'Directs salon campaigns, social media branding, promotions, and loyalty drives.',
                'salary_method' => 'basic_plus_commission',
                'default_basic_salary' => 100000.00,
                'commission_enabled' => true,
                'default_commission_rate' => 5.00,
                'commission_basis' => 'branch_sales',
                'overtime_eligible' => false,
                'overtime_rate_multiplier' => 1.00,
            ],

            // Support
            [
                'name' => 'Salon Assistant',
                'department' => 'Support',
                'description' => 'General floor support, client tea service, sanitization, and laundry handling.',
                'salary_method' => 'fixed_salary',
                'default_basic_salary' => 60000.00,
                'commission_enabled' => false,
                'default_commission_rate' => 0.00,
                'commission_basis' => 'personal_service',
                'overtime_eligible' => true,
                'overtime_rate_multiplier' => 1.50,
            ],
            [
                'name' => 'Cleaner / Housekeeping',
                'department' => 'Support',
                'description' => 'Maintains salon cleanliness, sterilization, waste disposal, and hygiene standards.',
                'salary_method' => 'fixed_salary',
                'default_basic_salary' => 55000.00,
                'commission_enabled' => false,
                'default_commission_rate' => 0.00,
                'commission_basis' => 'personal_service',
                'overtime_eligible' => true,
                'overtime_rate_multiplier' => 1.50,
            ],
        ];
    }
}
