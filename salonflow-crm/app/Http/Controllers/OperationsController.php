<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\CustomerPackage;
use App\Models\Package;
use App\Models\PackageItem;
use App\Models\Resource;
use App\Models\Room;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceMethod;
use App\Models\ServiceOptionGroup;
use App\Models\ServiceOptionValue;
use App\Models\ServicePriceRule;
use App\Models\Staff;
use App\Models\StaffLeave;
use App\Models\StaffSchedule;
use App\Models\StylistLevel;
use App\Models\Tenant;
use App\Models\WaitlistEntry;
use App\Services\AuditService;
use App\Services\BookingService;
use App\Services\DemoDataProvider;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperationsController extends Controller
{
    protected function getContext(Request $request): array
    {
        $tenant = TenantContext::getTenant();

        if (!$tenant) {
            $tenantId = $request->query('tenant_id', 1);
            $tenant = Tenant::find($tenantId) ?? Tenant::first();
            if ($tenant) {
                TenantContext::setTenant($tenant);
            }
        }

        if ($tenant) {
            $currentTenant = [
                'id' => $tenant->id,
                'slug' => $tenant->name,
                'name' => $tenant->business_name,
                'domain' => $tenant->name . '.salonflow.io',
                'currency' => $tenant->currency === 'EUR' ? '€' : ($tenant->currency === 'GBP' ? '£' : '$'),
                'currency_code' => $tenant->currency,
                'timezone' => $tenant->timezone,
                'phone' => $tenant->phone ?? '+1 (555) 000-0000',
                'email' => $tenant->email,
                'address' => $tenant->address ?? '',
                'logo' => $tenant->logo ?? '/images/logo-alpha.png',
                'branches_count' => $tenant->branches()->count(),
                'status' => $tenant->status,
                'created_at' => $tenant->created_at->format('Y-m-d'),
            ];

            $branches = $tenant->branches()->get()->map(function ($b) {
                return [
                    'id' => $b->id,
                    'tenant_id' => $b->tenant_id,
                    'name' => $b->name,
                    'code' => 'BR-' . $b->id,
                    'address' => $b->address ?? '',
                    'phone' => $b->phone ?? '',
                    'email' => $b->email ?? '',
                    'is_main' => (bool) $b->is_main_branch,
                    'staff_count' => $b->staff()->count(),
                    'chairs' => 8,
                    'status' => $b->status,
                    'hours' => '08:30 AM - 08:30 PM',
                ];
            })->toArray();

            if (empty($branches)) {
                $branches = DemoDataProvider::getBranches($tenant->id);
            }
        } else {
            $currentTenant = DemoDataProvider::getCurrentTenant(1);
            $branches = DemoDataProvider::getBranches(1);
        }

        $activeBranchId = session('active_branch_id');
        $currentBranch = null;
        if ($activeBranchId) {
            foreach ($branches as $b) {
                if ($b['id'] == $activeBranchId) {
                    $currentBranch = $b;
                    break;
                }
            }
        }
        if (!$currentBranch) {
            $currentBranch = $branches[0] ?? ['id' => 1, 'name' => 'Main Branch'];
        }

        return compact('currentTenant', 'branches', 'currentBranch');
    }

    public function calendar(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $branchId = $ctx['currentBranch']['id'];

        $dbAppointments = Appointment::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->with(['customer', 'services.service', 'services.staff'])
            ->latest('starts_at')
            ->get();

        if ($dbAppointments->isNotEmpty()) {
            $appointments = $dbAppointments->map(function ($apt) {
                $firstSvc = $apt->services->first();
                $staff = $firstSvc?->staff;
                $service = $firstSvc?->service;
                return [
                    'id' => $apt->id,
                    'code' => $apt->appointment_number,
                    'customer_name' => $apt->customer ? "{$apt->customer->first_name} {$apt->customer->last_name}" : 'Walk-in Guest',
                    'customer_phone' => $apt->customer?->phone ?? '',
                    'service' => $service?->name ?? 'General Service',
                    'staff' => $staff ? "{$staff->first_name} {$staff->last_name}" : 'Staff Specialist',
                    'date' => $apt->starts_at ? $apt->starts_at->format('Y-m-d') : date('Y-m-d'),
                    'time' => $apt->starts_at ? $apt->starts_at->format('h:i A') : '10:00 AM',
                    'duration' => $firstSvc?->duration_minutes ?? 60,
                    'status' => ucfirst(str_replace('_', ' ', $apt->status)),
                    'status_class' => in_array(strtolower($apt->status), ['completed', 'confirmed']) ? 'success' : (in_array(strtolower($apt->status), ['in_service', 'checked_in']) ? 'info' : 'warning'),
                ];
            })->toArray();
        } else {
            $appointments = DemoDataProvider::getAppointments();
        }

        $dbStaff = Staff::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('is_active', true)->get();
        $staff = $dbStaff->isNotEmpty() ? $dbStaff->map(fn($s) => ['id' => $s->id, 'name' => "{$s->first_name} {$s->last_name}", 'role' => $s->job_title, 'category' => $s->job_title ?? 'Master Stylist', 'color' => $s->color_code])->toArray() : DemoDataProvider::getStaff($tenantId);

        $dbServices = Service::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('is_active', true)->get();
        $services = $dbServices->isNotEmpty() ? $dbServices->map(fn($s) => ['id' => $s->id, 'name' => $s->name, 'price' => (float)$s->price, 'duration' => $s->duration_minutes])->toArray() : DemoDataProvider::getServices();

        $dbCustomers = Customer::withoutGlobalScopes()->where('tenant_id', $tenantId)->get();
        $customers = $dbCustomers->isNotEmpty() ? $dbCustomers->map(fn($c) => ['id' => $c->id, 'name' => "{$c->first_name} {$c->last_name}", 'phone' => $c->phone])->toArray() : DemoDataProvider::getCustomers();

        return view('operations.calendar', array_merge($ctx, compact('appointments', 'staff', 'services', 'customers')));
    }

    public function appointments(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $branchId = $ctx['currentBranch']['id'];

        $query = Appointment::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->with(['customer', 'branch', 'services.service', 'services.staff', 'services.room']);

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        } else {
            $query->where('branch_id', $branchId);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('date')) {
            $query->whereDate('starts_at', $request->date);
        }

        $dbAppointments = $query->latest('starts_at')->get();

        if ($dbAppointments->isNotEmpty()) {
            $appointments = $dbAppointments->map(function ($apt) {
                $firstSvc = $apt->services->first();
                $staff = $firstSvc?->staff;
                $service = $firstSvc?->service;
                $room = $firstSvc?->room;
                $totalPrice = (float) $apt->services->sum('price');
                if ($totalPrice <= 0 && $service) {
                    $totalPrice = (float) $service->price;
                }

                $statusMap = [
                    'confirmed' => 'success',
                    'checked_in' => 'info',
                    'in_service' => 'primary',
                    'completed' => 'success',
                    'cancelled' => 'danger',
                    'no_show' => 'warning',
                ];

                return [
                    'id' => $apt->id,
                    'code' => $apt->appointment_number,
                    'customer_name' => $apt->customer ? "{$apt->customer->first_name} {$apt->customer->last_name}" : 'Walk-in Guest',
                    'customer_phone' => $apt->customer?->phone ?? 'Unspecified',
                    'service' => $service?->name ?? 'Specialist Treatment',
                    'room' => $room?->name ?? 'Main Suite',
                    'staff' => $staff ? "{$staff->first_name} {$staff->last_name}" : 'Salon Specialist',
                    'date' => $apt->starts_at ? $apt->starts_at->format('M d, Y') : date('M d, Y'),
                    'time' => $apt->starts_at ? ($apt->starts_at->format('h:i A') . ' - ' . ($apt->ends_at ? $apt->ends_at->format('h:i A') : '')) : '10:00 AM',
                    'duration' => ($firstSvc?->duration_minutes ?? 60) . ' min',
                    'price' => $totalPrice,
                    'booking_source' => $apt->booking_source ?? 'Reception POS',
                    'status' => ucfirst(str_replace('_', ' ', $apt->status)),
                    'status_class' => $statusMap[strtolower($apt->status)] ?? 'info',
                ];
            })->toArray();
        } else {
            $appointments = DemoDataProvider::getAppointments();
        }

        $dbStaff = Staff::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('is_active', true)->get();
        $staff = $dbStaff->isNotEmpty() ? $dbStaff->map(fn($s) => ['id' => $s->id, 'name' => "{$s->first_name} {$s->last_name}", 'role' => $s->job_title, 'category' => $s->job_title ?? 'Master Stylist'])->toArray() : DemoDataProvider::getStaff($tenantId);

        $dbServices = Service::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('is_active', true)->get();
        $services = $dbServices->isNotEmpty() ? $dbServices->map(fn($s) => ['id' => $s->id, 'name' => $s->name, 'price' => (float)$s->price, 'duration' => $s->duration_minutes])->toArray() : DemoDataProvider::getServices();

        $dbCustomers = Customer::withoutGlobalScopes()->where('tenant_id', $tenantId)->get();
        $customers = $dbCustomers->isNotEmpty() ? $dbCustomers->map(fn($c) => ['id' => $c->id, 'name' => "{$c->first_name} {$c->last_name}", 'phone' => $c->phone])->toArray() : DemoDataProvider::getCustomers();

        return view('operations.appointments', array_merge($ctx, compact('appointments', 'staff', 'services', 'customers')));
    }

    public function storeAppointment(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $branchId = $request->input('branch_id') ?: $ctx['currentBranch']['id'];

        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'service_id' => ['required', 'exists:services,id'],
            'staff_id' => ['nullable', 'exists:staff,id'],
            'date' => ['required', 'date'],
            'time' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $service = Service::withoutGlobalScopes()->where('tenant_id', $tenantId)->findOrFail($validated['service_id']);
        $startTime = Carbon::parse($validated['date'] . ' ' . $validated['time']);
        $endTime = (clone $startTime)->addMinutes($service->duration_minutes ?: 60);

        try {
            $bookingService = new BookingService();
            $appointment = $bookingService->createAppointment([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'customer_id' => (int) $validated['customer_id'],
                'starts_at' => $startTime,
                'ends_at' => $endTime,
                'booking_source' => 'Reception POS',
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
                'services' => [
                    [
                        'service_id' => $service->id,
                        'staff_id' => !empty($validated['staff_id']) ? (int) $validated['staff_id'] : null,
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                        'price' => (float) $service->price,
                        'duration_minutes' => $service->duration_minutes ?: 60,
                    ]
                ]
            ]);

            return back()->with('success', "Appointment {$appointment->appointment_number} scheduled successfully!");
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    public function updateAppointmentStatus(Request $request, Appointment $appointment)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($appointment->tenant_id !== $tenantId) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => ['required', 'string'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $appointment->updateStatus($validated['status'], auth()->id(), $validated['reason'] ?? null);

        return back()->with('success', "Appointment {$appointment->appointment_number} status updated to '{$validated['status']}'.");
    }

    public function customers(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $dbCustomers = Customer::where('tenant_id', $tenantId)->get();
        if ($dbCustomers->isNotEmpty()) {
            $customers = $dbCustomers->map(function ($c) {
                return [
                    'id' => $c->id,
                    'name' => "{$c->first_name} {$c->last_name}",
                    'first_name' => $c->first_name,
                    'last_name' => $c->last_name,
                    'email' => $c->email ?? '',
                    'phone' => $c->phone ?? '',
                    'membership' => 'Classic Client',
                    'loyalty_points' => 100,
                    'total_visits' => 1,
                    'total_spend' => 0.00,
                    'preferred_staff' => 'Unassigned',
                    'preferred_service' => 'General Service',
                    'last_visit' => 'Recently added',
                    'status' => ucfirst($c->status),
                    'notes' => $c->notes ?? '',
                ];
            })->toArray();
        } else {
            $customers = DemoDataProvider::getCustomers();
        }

        $appointments = DemoDataProvider::getAppointments();

        return view('operations.customers', array_merge($ctx, compact('customers', 'appointments')));
    }

    public function storeCustomer(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'gender' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $customer = Customer::create(array_merge($validated, [
            'tenant_id' => $tenantId,
            'status' => 'active',
        ]));

        AuditService::log(
            action: 'customer_created',
            entityType: 'Customer',
            entityId: $customer->id,
            oldValues: null,
            newValues: $customer->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Customer '{$customer->first_name} {$customer->last_name}' added successfully.");
    }

    public function services(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $dbServices = Service::where('tenant_id', $tenantId)->with('category')->get();
        if ($dbServices->isNotEmpty()) {
            $services = $dbServices->map(function ($s) {
                return [
                    'id' => $s->id,
                    'name' => $s->name,
                    'category' => $s->category?->name ?? 'General',
                    'category_id' => $s->category_id ?? 1,
                    'duration' => $s->duration_minutes,
                    'buffer_time' => $s->buffer_time_before ?? 10,
                    'price' => (float) $s->price,
                    'cost' => (float) $s->cost,
                    'margin' => $s->price > 0 ? round((($s->price - $s->cost) / $s->price) * 100) : 0,
                    'color' => '#6366F1',
                    'active' => (bool) $s->is_active,
                    'status' => $s->is_active ? 'Active' : 'Inactive',
                    'popularity' => 90,
                    'staff_assigned' => ['Salon Specialist'],
                    'monthly_bookings' => 0,
                    'description' => $s->description ?? '',
                ];
            })->toArray();
        } else {
            $services = DemoDataProvider::getServices();
        }

        $staff = DemoDataProvider::getStaff($ctx['currentTenant']['id']);
        $categories = ServiceCategory::where('tenant_id', $tenantId)->get();

        return view('operations.services', array_merge($ctx, compact('services', 'staff', 'categories')));
    }

    public function storeService(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:service_categories,id'],
            'duration_minutes' => ['required', 'integer', 'min:5'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        if (empty($validated['category_id'])) {
            $cat = ServiceCategory::firstOrCreate(
                ['tenant_id' => $tenantId, 'name' => 'General Services'],
                ['description' => 'Default Services Category', 'is_active' => true]
            );
            $validated['category_id'] = $cat->id;
        }

        $service = Service::create(array_merge($validated, [
            'tenant_id' => $tenantId,
            'cost' => $validated['cost'] ?? 0.00,
            'is_active' => true,
        ]));

        AuditService::log(
            action: 'service_created',
            entityType: 'Service',
            entityId: $service->id,
            oldValues: null,
            newValues: $service->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Service '{$service->name}' added to menu.");
    }

    public function staff(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $dbStaff = Staff::where('tenant_id', $tenantId)
            ->with(['branches', 'stylistLevel', 'services', 'schedules', 'leaves', 'priceRules'])
            ->get();

        if ($dbStaff->isNotEmpty()) {
            $staff = $dbStaff->map(function ($st) {
                $initials = strtoupper(substr($st->first_name, 0, 1) . substr($st->last_name, 0, 1));
                $primaryBranch = $st->branches->where('pivot.is_primary', 1)->first() ?: $st->branches->first();
                $level = $st->stylistLevel;
                $levelPremium = (float) ($level?->default_premium ?? 0.00);
                $indPremium = (float) ($st->individual_premium ?? 0.00);
                $activePremium = $indPremium > 0 ? $indPremium : $levelPremium;

                return [
                    'id' => $st->id,
                    'name' => $st->full_name,
                    'first_name' => $st->first_name,
                    'last_name' => $st->last_name,
                    'email' => $st->email ?? '',
                    'phone' => $st->phone ?? '',
                    'employee_code' => $st->employee_code ?: ('EMP-' . str_pad((string)$st->id, 4, '0', STR_PAD_LEFT)),
                    'address' => $st->address ?? '',
                    'profile_photo' => $st->profile_photo ?? null,
                    'role' => $level?->name ?? ($st->job_title ?: 'Stylist'),
                    'job_title' => $st->job_title ?: 'Stylist',
                    'stylist_level_id' => $st->stylist_level_id,
                    'stylist_level_name' => $level?->name ?? 'Standard Stylist',
                    'stylist_level_premium' => $levelPremium,
                    'individual_premium' => $indPremium,
                    'effective_premium' => $activePremium,
                    'employment_type' => $st->employment_type ?: 'Full-Time',
                    'joining_date' => $st->joining_date ?: ($st->created_at ? $st->created_at->format('Y-m-d') : date('Y-m-d')),
                    'working_status' => $st->working_status ?: ($st->is_active ? 'Active' : 'Inactive'),
                    'category' => 'Hair',
                    'branches' => $st->branches->pluck('name')->toArray() ?: ['Main Branch'],
                    'branch_ids' => $st->branches->pluck('id')->toArray(),
                    'primary_branch_id' => $primaryBranch ? $primaryBranch->id : 1,
                    'branch_id' => $primaryBranch ? $primaryBranch->id : 1,
                    'branch_name' => $primaryBranch ? $primaryBranch->name : 'Main Branch',
                    'avatar' => $st->profile_photo,
                    'initials' => $initials ?: 'ST',
                    'color' => $st->color_code ?? '#4F46E5',
                    'color_code' => $st->color_code ?? '#4F46E5',
                    'is_active' => (bool) $st->is_active,
                    'status' => $st->is_active ? 'On Duty' : 'Inactive',
                    'status_class' => $st->is_active ? 'success' : 'neutral',
                    'rating' => 4.95,
                    'reviews_count' => 32,
                    'weekly_hours' => 40,
                    'commission_type' => $st->commission_type ?: 'percentage',
                    'commission_rate' => (float) ($st->commission_rate ?: 35.00),
                    'commission_amount' => (float) ($st->commission_amount ?: 0.00),
                    'today_appointments' => 4,
                    'today_revenue' => 420.00,
                    'utilization' => 85,
                    'bio' => $st->bio ?? '',
                    'assigned_service_ids' => $st->services->pluck('id')->toArray(),
                    'assigned_services' => $st->services->map(fn($svc) => [
                        'id' => $svc->id,
                        'name' => $svc->name,
                        'base_price' => (float) $svc->price,
                        'custom_price' => $svc->pivot->custom_price !== null ? (float) $svc->pivot->custom_price : null,
                        'custom_duration_minutes' => $svc->pivot->custom_duration_minutes,
                    ])->toArray(),
                    'service_prices' => $st->services->pluck('pivot.custom_price', 'id')->toArray(),
                    'service_durations' => $st->services->pluck('pivot.custom_duration_minutes', 'id')->toArray(),
                    'service_premiums' => $st->priceRules->whereNotNull('premium_override')->pluck('premium_override', 'service_id')->toArray(),
                    'schedules' => $st->schedules->keyBy('day_of_week')->toArray(),
                ];
            })->toArray();
        } else {
            $staff = DemoDataProvider::getStaff($ctx['currentTenant']['id']);
        }

        $dbServices = Service::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->with(['category'])
            ->get();

        $services = $dbServices->isNotEmpty()
            ? $dbServices->map(fn($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'category' => $s->category?->name ?? 'Hair Styling',
                'price' => (float) $s->price,
                'duration' => (int) $s->duration_minutes,
                'duration_minutes' => (int) $s->duration_minutes,
            ])->toArray()
            : DemoDataProvider::getServices();

        $dbBranches = Branch::where('tenant_id', $tenantId)->get();
        $branches = $dbBranches->isNotEmpty()
            ? $dbBranches->map(fn($b) => [
                'id' => $b->id,
                'name' => $b->name,
                'code' => 'BR-' . $b->id,
                'is_main' => (bool) $b->is_main_branch,
            ])->toArray()
            : DemoDataProvider::getBranches($tenantId);

        $stylistLevels = StylistLevel::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn($l) => [
                'id' => $l->id,
                'name' => $l->name,
                'code' => $l->code,
                'default_premium' => (float) $l->default_premium,
                'description' => $l->description,
            ])->toArray();

        // Check if active user has company admin permissions
        $user = auth()->user();
        $isCompanyAdmin = $user ? ($user->isSuperAdmin() || $user->isCompanyAdmin($tenantId)) : true;
        $canManageStaff = $user ? ($isCompanyAdmin || $user->hasPermission('staff.manage', $tenantId)) : true;

        return view('operations.staff', array_merge($ctx, compact(
            'staff',
            'services',
            'branches',
            'stylistLevels',
            'isCompanyAdmin',
            'canManageStaff'
        )));
    }

    public function storeStaff(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $user = auth()->user();
        if ($user && $user->cannot('create', Staff::class)) {
            abort(403, 'Unauthorized to add new staff.');
        }

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'employee_code' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'job_title' => ['required', 'string', 'max:100'],
            'stylist_level_id' => ['nullable', 'exists:stylist_levels,id'],
            'individual_premium' => ['nullable', 'numeric', 'min:0'],
            'employment_type' => ['nullable', 'string', 'max:50'],
            'joining_date' => ['nullable', 'date'],
            'working_status' => ['nullable', 'string', 'max:50'],
            'color_code' => ['nullable', 'string', 'max:20'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'branches' => ['nullable', 'array'],
            'branches.*' => ['exists:branches,id'],
            'commission_type' => ['nullable', 'string', 'in:percentage,fixed'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'commission_amount' => ['nullable', 'numeric', 'min:0'],
            'bio' => ['nullable', 'string', 'max:2000'],
        ]);

        $staff = DB::transaction(function () use ($tenantId, $validated) {
            $staff = Staff::create([
                'tenant_id' => $tenantId,
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'job_title' => $validated['job_title'],
                'stylist_level_id' => $validated['stylist_level_id'] ?? null,
                'individual_premium' => $validated['individual_premium'] ?? 0.00,
                'color_code' => $validated['color_code'] ?? '#4F46E5',
                'is_active' => true,
            ]);

            $staff->employee_code = $validated['employee_code'] ?? null;
            $staff->address = $validated['address'] ?? null;
            $staff->employment_type = $validated['employment_type'] ?? 'Full-Time';
            $staff->joining_date = $validated['joining_date'] ?? date('Y-m-d');
            $staff->working_status = $validated['working_status'] ?? 'Active';
            $staff->commission_type = $validated['commission_type'] ?? 'percentage';
            $staff->commission_rate = isset($validated['commission_rate']) ? (float) $validated['commission_rate'] : 30.00;
            $staff->commission_amount = isset($validated['commission_amount']) ? (float) $validated['commission_amount'] : 0.00;
            if (!empty($validated['bio'])) {
                $staff->bio = $validated['bio'];
            }
            $staff->save();

            $branches = $validated['branches'] ?? [];
            if (!empty($validated['branch_id']) && !in_array($validated['branch_id'], $branches)) {
                $branches[] = $validated['branch_id'];
            }

            if (!empty($branches)) {
                $primaryId = $validated['branch_id'] ?? $branches[0];
                $sync = [];
                foreach ($branches as $bId) {
                    $sync[$bId] = ['is_primary' => ((int)$bId === (int)$primaryId)];
                }
                $staff->branches()->sync($sync);
            }

            // Create default standard weekly shifts (Mon - Fri)
            $primaryBranchId = !empty($branches) ? $branches[0] : 1;
            for ($d = 0; $d <= 6; $d++) {
                $isWorking = ($d >= 1 && $d <= 5); // Mon-Fri
                StaffSchedule::create([
                    'tenant_id' => $tenantId,
                    'staff_id' => $staff->id,
                    'branch_id' => $primaryBranchId,
                    'day_of_week' => $d,
                    'start_time' => '09:00',
                    'end_time' => '17:30',
                    'is_working' => $isWorking,
                    'break_start' => '13:00',
                    'break_end' => '14:00',
                    'break_minutes' => 60,
                ]);
            }

            AuditService::log(
                action: 'staff_created',
                entityType: 'Staff',
                entityId: $staff->id,
                oldValues: null,
                newValues: $staff->toArray(),
                tenantId: $tenantId,
                userId: auth()->id()
            );

            return $staff;
        });

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Staff member '{$staff->full_name}' added successfully.",
                'staff' => $staff,
            ]);
        }

        return back()->with('success', "Staff member '{$staff->first_name} {$staff->last_name}' added successfully.");
    }

    public function showStaff(Request $request, Staff $staff)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($staff->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized staff member.');
        }

        $staff->load(['branches', 'stylistLevel', 'services', 'schedules', 'leaves', 'priceRules']);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'staff' => $this->formatStaffPayload($staff),
            ]);
        }

        return redirect()->route('operations.staff');
    }

    public function editStaff(Request $request, Staff $staff)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($staff->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized staff member.');
        }

        $user = auth()->user();
        if ($user && $user->cannot('update', $staff)) {
            abort(403, 'You do not have permission to edit this staff member.');
        }

        $staff->load(['branches', 'stylistLevel', 'services', 'schedules', 'leaves', 'priceRules']);

        $dbServices = Service::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->with(['category'])
            ->get();

        $services = $dbServices->isNotEmpty()
            ? $dbServices->map(fn($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'category' => $s->category?->name ?? 'General',
                'price' => (float) $s->price,
                'duration' => (int) $s->duration_minutes,
                'duration_minutes' => (int) $s->duration_minutes,
            ])->toArray()
            : DemoDataProvider::getServices();

        $branches = Branch::where('tenant_id', $tenantId)->get();
        if ($branches->isEmpty()) {
            $branches = DemoDataProvider::getBranches($tenantId);
        }

        $stylistLevels = StylistLevel::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'staff' => $this->formatStaffPayload($staff),
                'stylist_levels' => $stylistLevels,
                'branches' => $branches,
                'services' => $services,
            ]);
        }

        return view('operations.staff-edit', array_merge($ctx, compact(
            'staff',
            'stylistLevels',
            'branches',
            'services'
        )));
    }

    public function updateStaff(Request $request, Staff $staff)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($staff->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized staff member.');
        }

        $user = auth()->user();
        if ($user && $user->cannot('update', $staff)) {
            abort(403, 'You do not have permission to update staff details.');
        }

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'employee_code' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'job_title' => ['required', 'string', 'max:100'],
            'stylist_level_id' => ['nullable', 'exists:stylist_levels,id'],
            'individual_premium' => ['nullable', 'numeric', 'min:0'],
            'employment_type' => ['nullable', 'string', 'max:50'],
            'joining_date' => ['nullable', 'date'],
            'working_status' => ['nullable', 'string', 'max:50'],
            'color_code' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable'],
            'commission_type' => ['nullable', 'string', 'in:percentage,fixed'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'commission_amount' => ['nullable', 'numeric', 'min:0'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'branches' => ['nullable', 'array'],
            'branches.*' => ['exists:branches,id'],
            'primary_branch_id' => ['nullable', 'exists:branches,id'],
            'services' => ['nullable', 'array'],
            'services.*' => ['exists:services,id'],
            'service_prices' => ['nullable', 'array'],
            'service_durations' => ['nullable', 'array'],
            'service_premiums' => ['nullable', 'array'],
            'schedules' => ['nullable', 'array'],
        ]);

        DB::transaction(function () use ($staff, $validated, $tenantId) {
            $oldValues = $staff->toArray();
            $isActive = isset($validated['is_active']) ? (bool) $validated['is_active'] : $staff->is_active;

            $staff->fill([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'job_title' => $validated['job_title'],
                'stylist_level_id' => $validated['stylist_level_id'] ?? null,
                'individual_premium' => isset($validated['individual_premium']) ? (float) $validated['individual_premium'] : 0.00,
                'color_code' => $validated['color_code'] ?? ($staff->color_code ?: '#4F46E5'),
                'is_active' => $isActive,
            ]);

            $staff->employee_code = $validated['employee_code'] ?? null;
            $staff->address = $validated['address'] ?? null;
            $staff->employment_type = $validated['employment_type'] ?? 'Full-Time';
            if (!empty($validated['joining_date'])) {
                $staff->joining_date = $validated['joining_date'];
            }
            $staff->working_status = $validated['working_status'] ?? ($isActive ? 'Active' : 'Inactive');
            $staff->commission_type = $validated['commission_type'] ?? 'percentage';
            $staff->commission_rate = isset($validated['commission_rate']) ? (float) $validated['commission_rate'] : 30.00;
            $staff->commission_amount = isset($validated['commission_amount']) ? (float) $validated['commission_amount'] : 0.00;
            if (isset($validated['bio'])) {
                $staff->bio = $validated['bio'];
            }

            $staff->save();

            // 1. Sync Branches
            $selectedBranches = $validated['branches'] ?? [];
            $primaryBranchId = $validated['primary_branch_id'] ?? null;

            if (empty($selectedBranches) && $primaryBranchId) {
                $selectedBranches = [$primaryBranchId];
            }

            if (!empty($selectedBranches)) {
                if (!$primaryBranchId || !in_array($primaryBranchId, $selectedBranches)) {
                    $primaryBranchId = $selectedBranches[0];
                }
                $branchSync = [];
                foreach ($selectedBranches as $bId) {
                    $branchSync[$bId] = ['is_primary' => ((int)$bId === (int)$primaryBranchId)];
                }
                $staff->branches()->sync($branchSync);
            }

            // 2. Sync Services & Service Price Rules
            $selectedServices = $validated['services'] ?? [];
            $servicePrices = $validated['service_prices'] ?? [];
            $serviceDurations = $validated['service_durations'] ?? [];
            $servicePremiums = $validated['service_premiums'] ?? [];

            $serviceSync = [];
            foreach ($selectedServices as $svcId) {
                $customPrice = isset($servicePrices[$svcId]) && $servicePrices[$svcId] !== '' ? (float) $servicePrices[$svcId] : null;
                $customDuration = isset($serviceDurations[$svcId]) && $serviceDurations[$svcId] !== '' ? (int) $serviceDurations[$svcId] : null;
                $customPremium = isset($servicePremiums[$svcId]) && $servicePremiums[$svcId] !== '' ? (float) $servicePremiums[$svcId] : null;

                $serviceSync[$svcId] = [
                    'custom_price' => $customPrice,
                    'custom_duration_minutes' => $customDuration,
                ];

                // Synchronize ServicePriceRule for POS overrides
                if ($customPrice !== null || $customPremium !== null) {
                    ServicePriceRule::updateOrCreate(
                        [
                            'tenant_id' => $tenantId,
                            'service_id' => $svcId,
                            'staff_id' => $staff->id,
                        ],
                        [
                            'stylist_level_id' => $staff->stylist_level_id,
                            'price_override' => $customPrice,
                            'premium_override' => $customPremium,
                            'is_active' => true,
                        ]
                    );
                } else {
                    ServicePriceRule::where('tenant_id', $tenantId)
                        ->where('service_id', $svcId)
                        ->where('staff_id', $staff->id)
                        ->delete();
                }
            }
            $staff->services()->sync($serviceSync);

            // Clean up unassigned services from ServicePriceRule
            if (empty($selectedServices)) {
                ServicePriceRule::where('tenant_id', $tenantId)
                    ->where('staff_id', $staff->id)
                    ->delete();
            } else {
                ServicePriceRule::where('tenant_id', $tenantId)
                    ->where('staff_id', $staff->id)
                    ->whereNotIn('service_id', $selectedServices)
                    ->delete();
            }

            // 3. Sync Schedules
            if (isset($validated['schedules']) && is_array($validated['schedules'])) {
                $primaryBranch = $staff->primaryBranch();
                $bId = $primaryBranch ? $primaryBranch->id : 1;

                foreach ($validated['schedules'] as $day => $schedData) {
                    $dayOfWeek = (int) $day;
                    $isWorking = !empty($schedData['is_working']);
                    $startTime = !empty($schedData['start_time']) ? $schedData['start_time'] : '09:00';
                    $endTime = !empty($schedData['end_time']) ? $schedData['end_time'] : '17:30';
                    $breakStart = !empty($schedData['break_start']) ? $schedData['break_start'] : null;
                    $breakEnd = !empty($schedData['break_end']) ? $schedData['break_end'] : null;
                    $breakMin = !empty($schedData['break_minutes']) ? (int) $schedData['break_minutes'] : 0;

                    StaffSchedule::updateOrCreate(
                        [
                            'tenant_id' => $tenantId,
                            'staff_id' => $staff->id,
                            'day_of_week' => $dayOfWeek,
                        ],
                        [
                            'branch_id' => $bId,
                            'start_time' => $startTime,
                            'end_time' => $endTime,
                            'is_working' => $isWorking,
                            'break_start' => $breakStart,
                            'break_end' => $breakEnd,
                            'break_minutes' => $breakMin,
                        ]
                    );
                }
            }

            // 4. Audit Log
            AuditService::log(
                action: 'staff_updated',
                entityType: 'Staff',
                entityId: $staff->id,
                oldValues: $oldValues,
                newValues: $staff->fresh()->load(['branches', 'stylistLevel'])->toArray(),
                tenantId: $tenantId,
                userId: auth()->id()
            );
        });

        $freshStaff = $staff->fresh()->load(['branches', 'stylistLevel', 'services', 'schedules', 'leaves', 'priceRules']);
        $payload = $this->formatStaffPayload($freshStaff);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Staff member '{$freshStaff->full_name}' updated successfully.",
                'staff' => $payload,
            ]);
        }

        return redirect()->route('operations.staff')->with('success', "Staff member '{$freshStaff->full_name}' updated successfully.");
    }

    public function toggleStaffStatus(Request $request, Staff $staff)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($staff->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized staff member.');
        }

        $user = auth()->user();
        if ($user && $user->cannot('deactivate', $staff)) {
            abort(403, 'Only Company Admins can deactivate staff members.');
        }

        $oldStatus = $staff->is_active;
        $staff->is_active = !$oldStatus;
        $staff->working_status = $staff->is_active ? 'Active' : 'Deactivated';
        $staff->save();

        AuditService::log(
            action: $staff->is_active ? 'staff_activated' : 'staff_deactivated',
            entityType: 'Staff',
            entityId: $staff->id,
            oldValues: ['is_active' => $oldStatus],
            newValues: ['is_active' => $staff->is_active],
            tenantId: $tenantId,
            userId: auth()->id()
        );

        $msg = $staff->is_active
            ? "Staff member '{$staff->full_name}' activated successfully."
            : "Staff member '{$staff->full_name}' deactivated successfully.";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'is_active' => $staff->is_active,
                'status' => $staff->is_active ? 'On Duty' : 'Inactive',
                'status_class' => $staff->is_active ? 'success' : 'neutral',
            ]);
        }

        return back()->with('success', $msg);
    }

    protected function formatStaffPayload(Staff $st): array
    {
        $initials = strtoupper(substr($st->first_name, 0, 1) . substr($st->last_name, 0, 1));
        $primaryBranch = $st->branches->where('pivot.is_primary', 1)->first() ?: $st->branches->first();
        $level = $st->stylistLevel;
        $levelPremium = (float) ($level?->default_premium ?? 0.00);
        $indPremium = (float) ($st->individual_premium ?? 0.00);
        $activePremium = $indPremium > 0 ? $indPremium : $levelPremium;

        return [
            'id' => $st->id,
            'name' => $st->full_name,
            'first_name' => $st->first_name,
            'last_name' => $st->last_name,
            'email' => $st->email ?? '',
            'phone' => $st->phone ?? '',
            'employee_code' => $st->employee_code ?: ('EMP-' . str_pad((string)$st->id, 4, '0', STR_PAD_LEFT)),
            'address' => $st->address ?? '',
            'profile_photo' => $st->profile_photo ?? null,
            'role' => $level?->name ?? ($st->job_title ?: 'Stylist'),
            'job_title' => $st->job_title ?: 'Stylist',
            'stylist_level_id' => $st->stylist_level_id,
            'stylist_level_name' => $level?->name ?? 'Standard Stylist',
            'stylist_level_premium' => $levelPremium,
            'individual_premium' => $indPremium,
            'effective_premium' => $activePremium,
            'employment_type' => $st->employment_type ?: 'Full-Time',
            'joining_date' => $st->joining_date ?: ($st->created_at ? $st->created_at->format('Y-m-d') : date('Y-m-d')),
            'working_status' => $st->working_status ?: ($st->is_active ? 'Active' : 'Inactive'),
            'branches' => $st->branches->pluck('name')->toArray() ?: ['Main Branch'],
            'branch_ids' => $st->branches->pluck('id')->toArray(),
            'primary_branch_id' => $primaryBranch ? $primaryBranch->id : 1,
            'branch_name' => $primaryBranch ? $primaryBranch->name : 'Main Branch',
            'initials' => $initials ?: 'ST',
            'color' => $st->color_code ?? '#4F46E5',
            'color_code' => $st->color_code ?? '#4F46E5',
            'is_active' => (bool) $st->is_active,
            'status' => $st->is_active ? 'On Duty' : 'Inactive',
            'status_class' => $st->is_active ? 'success' : 'neutral',
            'rating' => 4.95,
            'reviews_count' => 32,
            'weekly_hours' => 40,
            'commission_type' => $st->commission_type ?: 'percentage',
            'commission_rate' => (float) ($st->commission_rate ?: 35.00),
            'commission_amount' => (float) ($st->commission_amount ?: 0.00),
            'bio' => $st->bio ?? '',
            'assigned_service_ids' => $st->services->pluck('id')->toArray(),
            'assigned_services' => $st->services->map(fn($svc) => [
                'id' => $svc->id,
                'name' => $svc->name,
                'base_price' => (float) $svc->price,
                'custom_price' => $svc->pivot->custom_price !== null ? (float) $svc->pivot->custom_price : null,
                'custom_duration_minutes' => $svc->pivot->custom_duration_minutes,
            ])->toArray(),
            'service_prices' => $st->services->pluck('pivot.custom_price', 'id')->toArray(),
            'service_durations' => $st->services->pluck('pivot.custom_duration_minutes', 'id')->toArray(),
            'service_premiums' => $st->priceRules->whereNotNull('premium_override')->pluck('premium_override', 'service_id')->toArray(),
            'schedules' => $st->schedules->keyBy('day_of_week')->toArray(),
            'leaves' => $st->leaves->toArray(),
        ];
    }

    public function branches(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $dbBranches = Branch::where('tenant_id', $tenantId)->get();
        if ($dbBranches->isNotEmpty()) {
            $ctx['branches'] = $dbBranches->map(function ($b) {
                return [
                    'id' => $b->id,
                    'tenant_id' => $b->tenant_id,
                    'name' => $b->name,
                    'code' => 'BR-' . $b->id,
                    'address' => $b->address ?? '',
                    'phone' => $b->phone ?? '',
                    'email' => $b->email ?? '',
                    'is_main' => (bool) $b->is_main_branch,
                    'staff_count' => $b->staff()->count(),
                    'chairs' => 8,
                    'status' => $b->status,
                    'hours' => '08:30 AM - 08:30 PM',
                ];
            })->toArray();
        }

        $staff = DemoDataProvider::getStaff($ctx['currentTenant']['id']);

        return view('operations.branches', array_merge($ctx, compact('staff')));
    }

    public function storeBranch(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $isMain = Branch::where('tenant_id', $tenantId)->count() === 0;

        $branch = Branch::create([
            'tenant_id' => $tenantId,
            'name' => $validated['name'],
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'is_main_branch' => $isMain,
            'status' => 'active',
        ]);

        AuditService::log(
            action: 'branch_created',
            entityType: 'Branch',
            entityId: $branch->id,
            oldValues: null,
            newValues: $branch->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Branch '{$branch->name}' created successfully.");
    }

    public function roomsResources(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $branchId = $ctx['currentBranch']['id'];

        $dbRooms = Room::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->get();

        if ($dbRooms->isNotEmpty()) {
            $rooms = $dbRooms->map(function ($r) {
                return [
                    'id' => $r->id,
                    'name' => $r->name,
                    'type' => 'Private Suite',
                    'capacity' => $r->capacity ?: 1,
                    'status' => $r->is_active ? 'Available' : 'Occupied',
                    'equipment' => $r->description ?: 'Styling Chair & Station',
                    'current_booking' => 'Open',
                ];
            })->toArray();
        } else {
            $rooms = [
                ['id' => 1, 'name' => 'VIP Luxury Suite 1', 'type' => 'Private Suite', 'capacity' => 2, 'status' => 'Available', 'equipment' => 'Hydrafacial Elite, Massage Bed', 'current_booking' => 'Open'],
                ['id' => 2, 'name' => 'Color & Balayage Bar', 'type' => 'Styling Zone', 'capacity' => 6, 'status' => 'Available', 'equipment' => '6x Ergonomic Hydraulic Chairs, Heat Lamps', 'current_booking' => 'Open'],
                ['id' => 3, 'name' => 'Facial Suite A', 'type' => 'Skincare Room', 'capacity' => 1, 'status' => 'Available', 'equipment' => 'Hyperbaric Oxygen Infuser, LED Bed', 'current_booking' => 'Open'],
                ['id' => 4, 'name' => 'Aromatherapy Massage Suite B', 'type' => 'Spa Room', 'capacity' => 1, 'status' => 'Reserved', 'equipment' => 'Heated Volcanic Stone Cradle, Sound Therapy', 'current_booking' => 'Open'],
            ];
        }

        $resources = Resource::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->get();

        return view('operations.rooms-resources', array_merge($ctx, compact('rooms', 'resources')));
    }

    public function storeRoom(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $branchId = $request->input('branch_id') ?: $ctx['currentBranch']['id'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $room = Room::create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'name' => $validated['name'],
            'capacity' => $validated['capacity'] ?? 1,
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('success', "Room '{$room->name}' added successfully.");
    }

    public function storeResource(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $branchId = $request->input('branch_id') ?: $ctx['currentBranch']['id'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1'],
            'type' => ['nullable', 'string', 'max:100'],
        ]);

        $resource = Resource::create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'name' => $validated['name'],
            'quantity' => $validated['quantity'],
            'type' => $validated['type'] ?? 'equipment',
            'is_active' => true,
        ]);

        return back()->with('success', "Resource '{$resource->name}' registered successfully.");
    }

    public function waitlist(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $branchId = $ctx['currentBranch']['id'];

        $dbWaitlist = WaitlistEntry::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->with(['customer', 'service', 'preferredStaff'])
            ->latest()
            ->get();

        if ($dbWaitlist->isNotEmpty()) {
            $waitlist = $dbWaitlist->map(function ($w) {
                return [
                    'id' => $w->id,
                    'customer' => $w->customer ? "{$w->customer->first_name} {$w->customer->last_name}" : 'Client',
                    'phone' => $w->customer?->phone ?? '',
                    'service' => $w->service?->name ?? 'General Treatment',
                    'preferred_staff' => $w->preferredStaff ? "{$w->preferredStaff->first_name} {$w->preferredStaff->last_name}" : 'Any Specialist',
                    'party_size' => 1,
                    'added_time' => $w->created_at ? $w->created_at->format('h:i A') : 'Recent',
                    'wait_time' => $w->created_at ? $w->created_at->diffForHumans(null, true) : '5 min',
                    'status' => ucfirst($w->status),
                    'priority' => 'Normal',
                ];
            })->toArray();
        } else {
            $waitlist = [
                ['id' => 1, 'customer' => 'Michael Torres', 'phone' => '+1 (555) 431-9082', 'service' => 'Precision Cut & Style', 'preferred_staff' => 'Elena Rostova', 'party_size' => 1, 'added_time' => '10:15 AM', 'wait_time' => '12 min', 'status' => 'Waiting', 'priority' => 'Normal'],
                ['id' => 2, 'customer' => 'Olivia Martinez', 'phone' => '+1 (555) 321-7654', 'service' => 'Hair Gloss Toner', 'preferred_staff' => 'Any Specialist', 'party_size' => 1, 'added_time' => '10:25 AM', 'wait_time' => '5 min', 'status' => 'Notified', 'priority' => 'Walk-in'],
            ];
        }

        $customers = Customer::withoutGlobalScopes()->where('tenant_id', $tenantId)->get();
        $services = Service::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('is_active', true)->get();
        $staff = Staff::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('is_active', true)->get();

        return view('operations.waitlist', array_merge($ctx, compact('waitlist', 'customers', 'services', 'staff')));
    }

    public function storeWaitlist(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $branchId = $request->input('branch_id') ?: $ctx['currentBranch']['id'];

        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'service_id' => ['required', 'exists:services,id'],
            'preferred_staff_id' => ['nullable', 'exists:staff,id'],
            'requested_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $entry = WaitlistEntry::create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'customer_id' => $validated['customer_id'],
            'service_id' => $validated['service_id'],
            'preferred_staff_id' => $validated['preferred_staff_id'] ?? null,
            'requested_date' => $validated['requested_date'] ?? date('Y-m-d'),
            'notes' => $validated['notes'] ?? null,
            'status' => 'waiting',
        ]);

        return back()->with('success', 'Client added to priority waitlist.');
    }

    public function updateWaitlistStatus(Request $request, WaitlistEntry $waitlist)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($waitlist->tenant_id !== $tenantId) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:waiting,notified,booked,cancelled'],
        ]);

        $waitlist->update(['status' => $validated['status']]);

        return back()->with('success', "Waitlist entry updated to '{$validated['status']}'.");
    }

    /**
     * Service Details & Dynamic Pricing Management
     */
    public function serviceManage(Request $request, Service $service)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($service->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized access to this service.');
        }

        $service->load(['category', 'methods', 'optionGroups.values', 'staff.stylistLevel']);

        $stylistLevels = StylistLevel::where('tenant_id', $tenantId)->where('is_active', true)->get();
        $allStaff = Staff::where('tenant_id', $tenantId)->where('is_active', true)->with('stylistLevel')->get();

        return view('operations.service-details', array_merge($ctx, compact('service', 'stylistLevels', 'allStaff')));
    }

    /**
     * Add Method to a Service (e.g. Full Hair Colour, Balayage)
     */
    public function storeServiceMethod(Request $request, Service $service)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($service->tenant_id !== $tenantId) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration_minutes' => ['required', 'integer', 'min:5'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $method = ServiceMethod::create([
            'tenant_id' => $tenantId,
            'service_id' => $service->id,
            'name' => $validated['name'],
            'price' => $validated['price'],
            'duration_minutes' => $validated['duration_minutes'],
            'description' => $validated['description'] ?? null,
            'sort_order' => $service->methods()->count() + 1,
            'is_active' => true,
        ]);

        AuditService::log(
            action: 'service_method_created',
            entityType: 'ServiceMethod',
            entityId: $method->id,
            oldValues: null,
            newValues: $method->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Service method '{$method->name}' added successfully.");
    }

    /**
     * Delete/Deactivate Service Method
     */
    public function deleteServiceMethod(Request $request, ServiceMethod $method)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($method->tenant_id !== $tenantId) {
            abort(403);
        }

        $method->delete();
        return back()->with('success', "Service method removed.");
    }

    /**
     * Add Option Group to Service (e.g. Hair Length)
     */
    public function storeServiceOptionGroup(Request $request, Service $service)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($service->tenant_id !== $tenantId) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'is_required' => ['nullable', 'boolean'],
        ]);

        $group = ServiceOptionGroup::create([
            'tenant_id' => $tenantId,
            'service_id' => $service->id,
            'name' => $validated['name'],
            'is_required' => $request->boolean('is_required'),
            'sort_order' => $service->optionGroups()->count() + 1,
            'is_active' => true,
        ]);

        return back()->with('success', "Option group '{$group->name}' created.");
    }

    /**
     * Add Option Value (e.g. Long Hair +$25.00)
     */
    public function storeServiceOptionValue(Request $request, ServiceOptionGroup $group)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($group->tenant_id !== $tenantId) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'price_adjustment' => ['required', 'numeric'],
        ]);

        $val = ServiceOptionValue::create([
            'tenant_id' => $tenantId,
            'group_id' => $group->id,
            'name' => $validated['name'],
            'price_adjustment' => $validated['price_adjustment'],
            'sort_order' => $group->values()->count() + 1,
            'is_active' => true,
        ]);

        return back()->with('success', "Option value '{$val->name}' added.");
    }

    /**
     * Delete Option Value
     */
    public function deleteServiceOptionValue(Request $request, ServiceOptionValue $value)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($value->tenant_id !== $tenantId) {
            abort(403);
        }

        $value->delete();
        return back()->with('success', "Option value removed.");
    }

    /**
     * Stylist Levels & Pricing Management
     */
    public function stylistLevels(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $levels = StylistLevel::where('tenant_id', $tenantId)->withCount('staff')->orderBy('sort_order')->get();
        $staff = Staff::where('tenant_id', $tenantId)->with(['stylistLevel', 'branches'])->get();

        return view('operations.stylist-levels', array_merge($ctx, compact('levels', 'staff')));
    }

    /**
     * Store or update Stylist Level
     */
    public function storeStylistLevel(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:50'],
            'default_premium' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $level = StylistLevel::create([
            'tenant_id' => $tenantId,
            'name' => $validated['name'],
            'code' => $validated['code'] ?? strtoupper(substr($validated['name'], 0, 6)),
            'default_premium' => $validated['default_premium'],
            'description' => $validated['description'] ?? null,
            'sort_order' => StylistLevel::where('tenant_id', $tenantId)->count() + 1,
            'is_active' => true,
        ]);

        AuditService::log(
            action: 'stylist_level_created',
            entityType: 'StylistLevel',
            entityId: $level->id,
            oldValues: null,
            newValues: $level->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Stylist level '{$level->name}' created with premium.");
    }

    /**
     * Packages Management (Bundles & Prepaid)
     */
    public function packages(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $packages = Package::where('tenant_id', $tenantId)->with(['items.service'])->latest()->get();
        $services = Service::where('tenant_id', $tenantId)->where('is_active', true)->get();
        $customerPackages = CustomerPackage::where('tenant_id', $tenantId)->with(['customer', 'package'])->latest()->limit(20)->get();

        return view('operations.packages', array_merge($ctx, compact('packages', 'services', 'customerPackages')));
    }

    /**
     * Store Package (Bundle or Prepaid)
     */
    public function storePackage(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:bundle,prepaid'],
            'price' => ['required', 'numeric', 'min:0'],
            'sessions_count' => ['required', 'integer', 'min:1'],
            'validity_days' => ['required', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:1000'],
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => ['exists:services,id'],
        ]);

        $package = Package::create([
            'tenant_id' => $tenantId,
            'name' => $validated['name'],
            'type' => $validated['type'],
            'price' => $validated['price'],
            'sessions_count' => $validated['sessions_count'],
            'validity_days' => $validated['validity_days'],
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        foreach ($validated['service_ids'] as $svcId) {
            PackageItem::create([
                'tenant_id' => $tenantId,
                'package_id' => $package->id,
                'service_id' => $svcId,
                'quantity' => $validated['type'] === 'prepaid' ? $validated['sessions_count'] : 1,
            ]);
        }

        AuditService::log(
            action: 'package_created',
            entityType: 'Package',
            entityId: $package->id,
            oldValues: null,
            newValues: $package->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Package '{$package->name}' created successfully.");
    }
}
