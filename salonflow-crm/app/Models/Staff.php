<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

/**
 * App\Models\Staff
 *
 * @property int $id
 * @property int $tenant_id
 * @property int|null $user_id
 * @property string $first_name
 * @property string $last_name
 * @property string|null $employee_code
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $address
 * @property string|null $profile_photo
 * @property string $job_title
 * @property string|null $employment_type
 * @property string|null $joining_date
 * @property int|null $stylist_level_id
 * @property float $individual_premium
 * @property string $commission_type
 * @property float $commission_rate
 * @property float $commission_amount
 * @property string|null $bio
 * @property string|null $color_code
 * @property bool $is_active
 * @property string $working_status
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 *
 * @property-read string $full_name
 * @property-read \App\Models\StylistLevel|null $stylistLevel
 * @property-read \App\Models\User|null $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Branch> $branches
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Service> $services
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ServicePriceRule> $priceRules
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\StaffSchedule> $schedules
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\StaffLeave> $leaves
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\StaffAttendance> $attendance
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Commission> $commissions
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AppointmentService> $appointmentServices
 */
class Staff extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'staff';

    protected static ?array $cachedStaffColumns = null;

    protected $fillable = [
        'tenant_id',
        'user_id',
        'stylist_level_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'job_title',
        'individual_premium',
        'bio',
        'color_code',
        'is_active',
        // Extended attributes:
        'employee_code',
        'nic',
        'address',
        'city',
        'district',
        'province',
        'postal_code',
        'profile_photo',
        'employment_type',
        'joining_date',
        'working_status',
        'commission_type',
        'commission_rate',
        'commission_amount',
    ];

    protected function casts(): array
    {
        return [
            'individual_premium' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected function hasTableColumn(string $column): bool
    {
        if (static::$cachedStaffColumns === null) {
            try {
                static::$cachedStaffColumns = Schema::getColumnListing('staff');
            } catch (\Throwable $e) {
                static::$cachedStaffColumns = [];
            }
        }
        return in_array($column, static::$cachedStaffColumns, true);
    }

    protected function parseBioMetadata(): array
    {
        $bio = $this->attributes['bio'] ?? null;
        if (empty($bio)) {
            return [];
        }
        if (str_starts_with(trim($bio), '{')) {
            $decoded = json_decode($bio, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return ['bio_text' => $bio];
    }

    protected function getMetadata(string $key, mixed $default = null): mixed
    {
        if ($this->hasTableColumn($key)) {
            return $this->attributes[$key] ?? $default;
        }

        $meta = $this->parseBioMetadata();
        return $meta[$key] ?? $default;
    }

    protected function setMetadata(string $key, mixed $value): void
    {
        if ($this->hasTableColumn($key)) {
            $this->attributes[$key] = $value;
            return;
        }

        $meta = $this->parseBioMetadata();
        $meta[$key] = $value;
        $this->attributes['bio'] = json_encode($meta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function getBioAttribute(): ?string
    {
        $meta = $this->parseBioMetadata();
        return $meta['bio_text'] ?? ($this->attributes['bio'] ?? null);
    }

    public function setBioAttribute(?string $value): void
    {
        if ($this->hasTableColumn('employee_code')) {
            $this->attributes['bio'] = $value;
            return;
        }

        $meta = $this->parseBioMetadata();
        $meta['bio_text'] = $value;
        $this->attributes['bio'] = json_encode($meta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function getEmployeeCodeAttribute(): ?string
    {
        return $this->getMetadata('employee_code', $this->id ? ('EMP-' . str_pad((string)$this->id, 4, '0', STR_PAD_LEFT)) : null);
    }

    public function setEmployeeCodeAttribute(?string $value): void
    {
        $this->setMetadata('employee_code', $value);
    }

    public function getAddressAttribute(): ?string
    {
        return $this->getMetadata('address');
    }

    public function setAddressAttribute(?string $value): void
    {
        $this->setMetadata('address', $value);
    }

    public function getProfilePhotoAttribute(): ?string
    {
        return $this->getMetadata('profile_photo');
    }

    public function setProfilePhotoAttribute(?string $value): void
    {
        $this->setMetadata('profile_photo', $value);
    }

    public function getEmploymentTypeAttribute(): ?string
    {
        return $this->getMetadata('employment_type', 'Full-Time');
    }

    public function setEmploymentTypeAttribute(?string $value): void
    {
        $this->setMetadata('employment_type', $value);
    }

    public function getJoiningDateAttribute(): ?string
    {
        return $this->getMetadata('joining_date', $this->created_at?->format('Y-m-d'));
    }

    public function setJoiningDateAttribute(?string $value): void
    {
        $this->setMetadata('joining_date', $value);
    }

    public function getWorkingStatusAttribute(): ?string
    {
        return $this->getMetadata('working_status', $this->is_active ? 'Active' : 'Inactive');
    }

    public function setWorkingStatusAttribute(?string $value): void
    {
        $this->setMetadata('working_status', $value);
    }

    public function getCommissionTypeAttribute(): string
    {
        return $this->getMetadata('commission_type', 'percentage');
    }

    public function setCommissionTypeAttribute(?string $value): void
    {
        $this->setMetadata('commission_type', $value ?? 'percentage');
    }

    public function getCommissionRateAttribute(): float
    {
        return (float) $this->getMetadata('commission_rate', 30.00);
    }

    public function setCommissionRateAttribute(mixed $value): void
    {
        $this->setMetadata('commission_rate', (float) $value);
    }

    public function getCommissionAmountAttribute(): float
    {
        return (float) $this->getMetadata('commission_amount', 0.00);
    }

    public function setCommissionAmountAttribute(mixed $value): void
    {
        $this->setMetadata('commission_amount', (float) $value);
    }

    public function stylistLevel(): BelongsTo
    {
        return $this->belongsTo(StylistLevel::class, 'stylist_level_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'staff_branches')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function primaryBranch(): ?Branch
    {
        return $this->branches()->wherePivot('is_primary', true)->first()
            ?: $this->branches()->first();
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'staff_services')
            ->withPivot(['custom_duration_minutes', 'custom_price'])
            ->withTimestamps();
    }

    public function priceRules(): HasMany
    {
        return $this->hasMany(ServicePriceRule::class, 'staff_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(StaffSchedule::class);
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(StaffLeave::class);
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(StaffAttendance::class);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(Commission::class);
    }

    public function appointmentServices(): HasMany
    {
        return $this->hasMany(AppointmentService::class);
    }
}
