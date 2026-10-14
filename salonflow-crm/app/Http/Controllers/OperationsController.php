<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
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
use App\Models\EmployeeCompensationPolicy;
use App\Models\EmployeeJobPosition;
use App\Models\ServicePriceRule;
use App\Models\Staff;
use App\Models\StaffLeave;
use App\Models\StaffSchedule;
use App\Models\StylistLevel;
use App\Models\Tenant;
use App\Models\WaitlistEntry;
use App\Services\AppointmentService;
use App\Services\AuditService;
use App\Services\BookingService;
use App\Services\DemoDataProvider;
use App\Services\StaffService;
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
            $tenantId = session('active_tenant_id') ?? session('impersonated_tenant_id') ?? $request->query('tenant_id');
            if ($tenantId) {
                $tenant = Tenant::find($tenantId);
            }
        }

        if (!$tenant && auth()->check() && !auth()->user()->isSuperAdmin()) {
            $tenant = auth()->user()->tenants()->wherePivot('status', 'active')->first();
        }

        if (!$tenant && auth()->check() && auth()->user()->isSuperAdmin()) {
            $tenant = Tenant::first();
        }

        if (!$tenant) {
            abort(403, 'No company context selected or available.');
        }

        TenantContext::setTenant($tenant);

        $currentTenant = [
            'id' => $tenant->id,
            'slug' => $tenant->name,
            'name' => $tenant->business_name,
            'domain' => $tenant->name . '.salonflow.io',
            'currency' => $tenant->currency === 'EUR' ? '€' : ($tenant->currency === 'GBP' ? '£' : ($tenant->currency === 'USD' ? '$' : 'Rs.')),
            'currency_code' => $tenant->currency ?: 'LKR',
            'timezone' => $tenant->timezone ?: 'Asia/Colombo',
            'phone' => $tenant->phone ?? '',
            'email' => $tenant->email,
            'address' => $tenant->address ?? '',
            'logo' => $tenant->logo ?? '/images/logo-alpha.png',
            'branches_count' => 0,
            'status' => $tenant->status,
            'created_at' => $tenant->created_at->format('Y-m-d'),
        ];

        $branchModels = $tenant->branches()->withCount('staff')->get();
        $currentTenant['branches_count'] = $branchModels->count();

        $branches = $branchModels->map(function (Branch $b): array {
            return [
                'id' => $b->id,
                'tenant_id' => $b->tenant_id,
                'name' => $b->name,
                'code' => 'BR-' . $b->id,
                'address' => $b->address ?? '',
                'phone' => $b->phone ?? '',
                'email' => $b->email ?? '',
                'is_main' => (bool) $b->is_main_branch,
                'staff_count' => (int) ($b->staff_count ?? 0),
                'chairs' => 8,
                'status' => $b->status,
                'hours' => '08:30 AM - 08:30 PM',
            ];
        })->toArray();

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
        if (!$currentBranch && !empty($branches)) {
            $currentBranch = $branches[0];
        }

        return compact('currentTenant', 'branches', 'currentBranch');
    }

    public function calendar(Request $request, ?AppointmentService $appointmentService = null)
    {
        $appointmentService ??= app(AppointmentService::class);
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $branchId = $ctx['currentBranch']['id'] ?? null;

        $appointments = $appointmentService->getCalendarAppointments($tenantId, $branchId);

        $dbStaff = Staff::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('is_active', true)->get();
        $staff = $dbStaff->map(fn($s) => ['id' => $s->id, 'name' => "{$s->first_name} {$s->last_name}", 'role' => $s->job_title, 'category' => $s->job_title ?? 'Stylist', 'color' => $s->color_code])->toArray();

        $dbServices = Service::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('is_active', true)->get();
        $services = $dbServices->map(fn($s) => ['id' => $s->id, 'name' => $s->name, 'price' => (float)$s->price, 'duration' => $s->duration_minutes])->toArray();

        $dbCustomers = Customer::withoutGlobalScopes()->where('tenant_id', $tenantId)->latest()->take(50)->get();
        $customers = $dbCustomers->map(fn($c) => ['id' => $c->id, 'name' => "{$c->first_name} {$c->last_name}", 'phone' => $c->phone])->toArray();

        return view('operations.calendar', array_merge($ctx, compact('appointments', 'staff', 'services', 'customers')));
    }

    public function appointments(Request $request, ?AppointmentService $appointmentService = null)
    {
        $appointmentService ??= app(AppointmentService::class);
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $branchId = $request->filled('branch_id') ? (int) $request->branch_id : ($ctx['currentBranch']['id'] ?? null);

        $appointments = $appointmentService->getAppointmentsList(
            $tenantId,
            $branchId,
            $request->input('status'),
            $request->input('date')
        );

        $dbStaff = Staff::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('is_active', true)->get();
        $staff = $dbStaff->map(fn($s) => ['id' => $s->id, 'name' => "{$s->first_name} {$s->last_name}", 'role' => $s->job_title, 'category' => $s->job_title ?? 'Stylist'])->toArray();

        $dbServices = Service::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('is_active', true)->get();
        $services = $dbServices->map(fn($s) => ['id' => $s->id, 'name' => $s->name, 'price' => (float)$s->price, 'duration' => $s->duration_minutes])->toArray();

        $dbCustomers = Customer::withoutGlobalScopes()->where('tenant_id', $tenantId)->latest()->take(50)->get();
        $customers = $dbCustomers->map(fn($c) => ['id' => $c->id, 'name' => "{$c->first_name} {$c->last_name}", 'phone' => $c->phone])->toArray();

        return view('operations.appointments', array_merge($ctx, compact('appointments', 'staff', 'services', 'customers')));
    }

    public function storeAppointment(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'customer_id' => ['required', \Illuminate\Validation\Rule::exists('customers', 'id')->where('tenant_id', $tenantId)],
            'service_id' => ['required', \Illuminate\Validation\Rule::exists('services', 'id')->where('tenant_id', $tenantId)],
            'staff_id' => ['nullable', \Illuminate\Validation\Rule::exists('staff', 'id')->where('tenant_id', $tenantId)],
            'branch_id' => ['nullable', \Illuminate\Validation\Rule::exists('branches', 'id')->where('tenant_id', $tenantId)],
            'date' => ['required', 'date'],
            'time' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $branchId = $validated['branch_id'] ?? ($ctx['currentBranch']['id'] ?? null);
        if (!$branchId || !Branch::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('id', $branchId)->exists()) {
            $branchId = Branch::withoutGlobalScopes()->where('tenant_id', $tenantId)->value('id');
        }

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

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => "Appointment {$appointment->appointment_number} scheduled successfully!",
                    'appointment' => $appointment,
                ]);
            }

            return back()->with('success', "Appointment {$appointment->appointment_number} scheduled successfully!");
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Appointment creation error: ' . $e->getMessage(), ['exception' => $e]);
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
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

    public function updateAppointment(Request $request, Appointment $appointment)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($appointment->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized appointment access attempt.');
        }

        $validated = $request->validate([
            'staff_id' => ['nullable', 'exists:staff,id'],
            'date' => ['nullable', 'date'],
            'time' => ['nullable', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
            'status' => ['nullable', 'string'],
        ]);

        $oldValues = $appointment->only(['starts_at', 'ends_at', 'notes', 'status']);

        if (!empty($validated['date']) && !empty($validated['time'])) {
            $startTime = Carbon::parse($validated['date'] . ' ' . $validated['time']);
            $duration = $appointment->starts_at && $appointment->ends_at
                ? $appointment->starts_at->diffInMinutes($appointment->ends_at)
                : 60;
            $appointment->starts_at = $startTime;
            $appointment->ends_at = (clone $startTime)->addMinutes($duration);
        }

        if (isset($validated['notes'])) {
            $appointment->notes = $validated['notes'];
        }

        if (!empty($validated['status'])) {
            $appointment->status = $validated['status'];
        }

        $appointment->save();

        if (!empty($validated['staff_id'])) {
            /** @var \App\Models\AppointmentService|null $appService */
            $appService = $appointment->services()->first();
            if ($appService instanceof \Illuminate\Database\Eloquent\Model) {
                $appService->update(['staff_id' => (int) $validated['staff_id']]);
            }
        }

        AuditService::log(
            action: 'appointment_updated',
            entityType: 'Appointment',
            entityId: $appointment->id,
            oldValues: $oldValues,
            newValues: $appointment->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Appointment {$appointment->appointment_number} updated successfully.");
    }

    public function customers(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $query = Customer::where('tenant_id', $tenantId);

        if ($request->filled('search')) {
            $term = '%' . trim($request->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('first_name', 'like', $term)
                  ->orWhere('last_name', 'like', $term)
                  ->orWhere('phone', 'like', $term)
                  ->orWhere('email', 'like', $term);
            });
        }

        $paginator = $query->latest()->paginate(25)->withQueryString();

        $customers = $paginator->getCollection()->map(function ($c) {
            return [
                'id' => $c->id,
                'name' => "{$c->first_name} {$c->last_name}",
                'first_name' => $c->first_name,
                'last_name' => $c->last_name,
                'email' => $c->email ?? '',
                'phone' => $c->phone ?? '',
                'formatted_phone' => \App\Services\SriLankanLocalizationService::formatPhone($c->phone),
                'alt_phone' => $c->alt_phone ?? '',
                'address' => $c->address ?? '',
                'city' => $c->city ?? '',
                'district' => $c->district ?? '',
                'province' => $c->province ?? '',
                'postal_code' => $c->postal_code ?? '',
                'membership' => 'Classic Client',
                'loyalty_points' => (int) ($c->loyalty_points ?? 0),
                'total_visits' => 1,
                'total_spend' => 0.00,
                'preferred_staff' => 'Unassigned',
                'preferred_service' => 'General Service',
                'last_visit' => 'Recently added',
                'status' => ucfirst($c->status ?? 'active'),
                'notes' => $c->notes ?? '',
            ];
        })->toArray();

        $appointments = Appointment::withoutGlobalScopes()->where('tenant_id', $tenantId)->with(['customer', 'services.service'])->latest('starts_at')->take(10)->get()->map(function ($a) {
            return [
                'id' => $a->id,
                'customer_name' => $a->customer ? "{$a->customer->first_name} {$a->customer->last_name}" : 'Client',
                'service' => $a->services->first()?->service?->name ?? 'Service',
                'date' => $a->starts_at?->format('d/m/Y') ?? date('d/m/Y'),
                'time' => $a->starts_at?->format('h:i A') ?? '10:00 AM',
                'status' => $a->status,
            ];
        })->toArray();

        $provinces = \App\Services\SriLankanLocalizationService::getProvinces();
        $districts = \App\Services\SriLankanLocalizationService::getAllDistricts();
        $provincesAndDistricts = \App\Services\SriLankanLocalizationService::PROVINCES_AND_DISTRICTS;

        return view('operations.customers', array_merge($ctx, compact('customers', 'paginator', 'appointments', 'provinces', 'districts', 'provincesAndDistricts')));
    }

    public function searchCustomers(Request $request): \Illuminate\Http\JsonResponse
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $query = trim((string) $request->input('query', ''));

        $customers = Customer::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->when($query !== '', function ($q) use ($query) {
                $term = "%{$query}%";
                $q->where(function ($sub) use ($term) {
                    $sub->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->limit(20)
            ->get(['id', 'first_name', 'last_name', 'phone', 'email', 'status']);

        return response()->json([
            'success' => true,
            'customers' => $customers->map(fn($c) => [
                'id' => $c->id,
                'name' => "{$c->first_name} {$c->last_name}",
                'phone' => $c->phone,
                'email' => $c->email,
            ]),
        ]);
    }

    public function storeCustomer(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'alt_phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'gender' => ['nullable', 'string', 'max:20'],
            'birth_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (!empty($validated['phone']) && !\App\Services\SriLankanLocalizationService::isValidPhoneNumber($validated['phone'])) {
            return back()->withInput()->withErrors(['phone' => 'Please provide a valid Sri Lankan phone number (e.g. 0771234567 or +94771234567).']);
        }
        $validated['phone'] = \App\Services\SriLankanLocalizationService::normalizePhoneNumber($validated['phone'] ?? null);

        if (!empty($validated['alt_phone']) && !\App\Services\SriLankanLocalizationService::isValidPhoneNumber($validated['alt_phone'])) {
            return back()->withInput()->withErrors(['alt_phone' => 'Please provide a valid Sri Lankan alternative phone number.']);
        }
        $validated['alt_phone'] = \App\Services\SriLankanLocalizationService::normalizePhoneNumber($validated['alt_phone'] ?? null);

        $customer = Customer::create([
            'tenant_id' => $tenantId,
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'] ?? '',
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'],
            'alt_phone' => $validated['alt_phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'district' => $validated['district'] ?? null,
            'province' => $validated['province'] ?? null,
            'postal_code' => $validated['postal_code'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'birth_date' => $validated['birth_date'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'status' => 'active',
        ]);

        AuditService::log(
            action: 'customer_created',
            entityType: 'Customer',
            entityId: $customer->id,
            oldValues: null,
            newValues: $customer->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Customer '{$customer->first_name} {$customer->last_name}' added successfully.",
                'customer' => $customer,
            ]);
        }

        return back()->with('success', "Customer '{$customer->first_name} {$customer->last_name}' added successfully.");
    }

    public function updateCustomer(Request $request, Customer $customer)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($customer->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized customer access attempt.');
        }

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'alt_phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'gender' => ['nullable', 'string', 'max:20'],
            'birth_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        if (!empty($validated['phone']) && !\App\Services\SriLankanLocalizationService::isValidPhoneNumber($validated['phone'])) {
            return back()->withInput()->withErrors(['phone' => 'Please provide a valid Sri Lankan phone number (e.g. 0771234567 or +94771234567).']);
        }
        $validated['phone'] = \App\Services\SriLankanLocalizationService::normalizePhoneNumber($validated['phone'] ?? null);

        if (!empty($validated['alt_phone']) && !\App\Services\SriLankanLocalizationService::isValidPhoneNumber($validated['alt_phone'])) {
            return back()->withInput()->withErrors(['alt_phone' => 'Please provide a valid Sri Lankan alternative phone number.']);
        }
        $validated['alt_phone'] = \App\Services\SriLankanLocalizationService::normalizePhoneNumber($validated['alt_phone'] ?? null);

        $oldValues = $customer->only(['first_name', 'last_name', 'email', 'phone', 'alt_phone', 'address', 'city', 'district', 'province', 'postal_code', 'gender', 'birth_date', 'notes', 'status']);
        $customer->update($validated);

        AuditService::log(
            action: 'customer_updated',
            entityType: 'Customer',
            entityId: $customer->id,
            oldValues: $oldValues,
            newValues: $validated,
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Customer '{$customer->first_name} {$customer->last_name}' updated successfully.");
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
            $services = [];
        }

        $staff = Staff::withoutGlobalScopes()->where('tenant_id', $tenantId)->get()->map(function ($s) {
            return [
                'id' => $s->id,
                'name' => "{$s->first_name} {$s->last_name}",
                'job_title' => $s->job_title ?? 'Stylist',
            ];
        })->toArray();
        $categories = ServiceCategory::where('tenant_id', $tenantId)->orderBy('sort_order')->orderBy('name')->get();

        return view('operations.services', array_merge($ctx, compact('services', 'staff', 'categories')));
    }

    public function storeService(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => [
                'required',
                \Illuminate\Validation\Rule::exists('service_categories', 'id')->where('tenant_id', $tenantId),
            ],
            'duration_minutes' => ['required', 'integer', 'min:5'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'category_id.required' => 'Please select a valid service category. You can add one using "+ Add Category".',
            'category_id.exists' => 'The selected service category does not belong to your company.',
        ]);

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

    public function updateService(Request $request, Service $service)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($service->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized service access attempt.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => [
                'nullable',
                \Illuminate\Validation\Rule::exists('service_categories', 'id')->where('tenant_id', $tenantId),
            ],
            'duration_minutes' => ['required', 'integer', 'min:5'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $oldValues = $service->only(['name', 'category_id', 'duration_minutes', 'price', 'cost', 'description', 'is_active']);

        $service->update([
            'name' => $validated['name'],
            'category_id' => $validated['category_id'] ?? $service->category_id,
            'duration_minutes' => $validated['duration_minutes'],
            'price' => $validated['price'],
            'cost' => $validated['cost'] ?? $service->cost,
            'description' => $validated['description'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $service->is_active,
        ]);

        AuditService::log(
            action: 'service_updated',
            entityType: 'Service',
            entityId: $service->id,
            oldValues: $oldValues,
            newValues: $service->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Service '{$service->name}' updated successfully.");
    }

    public function toggleServiceStatus(Request $request, Service $service)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($service->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized service access attempt.');
        }

        $service->update(['is_active' => !$service->is_active]);
        $statusStr = $service->is_active ? 'activated' : 'deactivated';

        AuditService::log(
            action: 'service_status_toggled',
            entityType: 'Service',
            entityId: $service->id,
            oldValues: ['is_active' => !$service->is_active],
            newValues: ['is_active' => $service->is_active],
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Service '{$service->name}' has been {$statusStr}.");
    }

    public function storeServiceCategory(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                \Illuminate\Validation\Rule::unique('service_categories', 'name')->where('tenant_id', $tenantId),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer'],
        ], [
            'name.unique' => 'A service category with this name already exists in your company.',
        ]);

        $category = ServiceCategory::create([
            'tenant_id' => $tenantId,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'sort_order' => $validated['sort_order'] ?? (ServiceCategory::where('tenant_id', $tenantId)->count() + 1),
            'is_active' => true,
        ]);

        AuditService::log(
            action: 'service_category_created',
            entityType: 'ServiceCategory',
            entityId: $category->id,
            oldValues: null,
            newValues: $category->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Service category '{$category->name}' created successfully.",
                'category' => $category,
            ]);
        }

        return back()->with('success', "Service category '{$category->name}' created successfully.");
    }

    public function updateServiceCategory(Request $request, ServiceCategory $category)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($category->tenant_id !== $tenantId) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                \Illuminate\Validation\Rule::unique('service_categories', 'name')
                    ->where('tenant_id', $tenantId)
                    ->ignore($category->id),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'A service category with this name already exists in your company.',
        ]);

        $oldValues = $category->toArray();

        $category->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? $category->description,
            'sort_order' => $validated['sort_order'] ?? $category->sort_order,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $category->is_active,
        ]);

        AuditService::log(
            action: 'service_category_updated',
            entityType: 'ServiceCategory',
            entityId: $category->id,
            oldValues: $oldValues,
            newValues: $category->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Service category '{$category->name}' updated successfully.");
    }

    public function toggleServiceCategoryStatus(Request $request, ServiceCategory $category)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($category->tenant_id !== $tenantId) {
            abort(403);
        }

        $category->update(['is_active' => !$category->is_active]);
        $statusStr = $category->is_active ? 'activated' : 'deactivated';

        AuditService::log(
            action: 'service_category_status_toggled',
            entityType: 'ServiceCategory',
            entityId: $category->id,
            oldValues: ['is_active' => !$category->is_active],
            newValues: ['is_active' => $category->is_active],
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Service category '{$category->name}' has been {$statusStr}.");
    }

    public function staff(Request $request, ?StaffService $staffService = null)
    {
        $staffService ??= app(StaffService::class);
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $staff = $staffService->getStaffRoster($tenantId);

        $dbServices = Service::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->with(['category'])
            ->get();

        $services = $dbServices->map(fn($s) => [
            'id' => $s->id,
            'name' => $s->name,
            'category' => $s->category?->name ?? 'General Service',
            'price' => (float) $s->price,
            'duration' => (int) $s->duration_minutes,
            'duration_minutes' => (int) $s->duration_minutes,
        ])->toArray();

        $dbBranches = Branch::where('tenant_id', $tenantId)->get();
        $branches = $dbBranches->map(fn(Branch $b) => [
            'id' => $b->id,
            'name' => $b->name,
            'code' => 'BR-' . $b->id,
            'is_main' => (bool) $b->is_main_branch,
        ])->toArray();

        $stylistLevels = $staffService->getStylistLevels($tenantId);

        // Check if active user has company admin permissions
        $user = auth()->user();
        $isCompanyAdmin = $user ? ($user->isSuperAdmin() || $user->isCompanyAdmin($tenantId)) : true;
        $canManageStaff = $user ? ($isCompanyAdmin || $user->hasPermission('staff.manage', $tenantId)) : true;

        $jobPositions = $staffService->getJobPositions($tenantId);
        $jobPositionTemplates = EmployeeJobPosition::getTemplates();

        return view('operations.staff', array_merge($ctx, compact(
            'staff',
            'services',
            'branches',
            'stylistLevels',
            'jobPositions',
            'jobPositionTemplates',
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

        // Load valid branches for this company only
        $tenantBranches = Branch::where('tenant_id', $tenantId)->get();
        if ($tenantBranches->isEmpty()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No branches exist for this company. Please create a branch before adding staff.',
                ], 422);
            }
            return back()->withErrors(['branch_id' => 'No branches exist for this company. Please create a branch before adding staff.'])->withInput();
        }
        $tenantBranchIds = $tenantBranches->pluck('id')->toArray();

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'nic' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'employee_code' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'job_title' => ['required', 'string', 'max:100'],
            'job_position_id' => ['nullable', \Illuminate\Validation\Rule::exists('employee_job_positions', 'id')->where('tenant_id', $tenantId)],
            'salary_method' => ['nullable', 'string', 'in:fixed_salary,commission_only,basic_plus_commission'],
            'basic_salary' => ['nullable', 'numeric', 'min:0'],
            'commission_enabled' => ['nullable'],
            'commission_basis' => ['nullable', 'string', 'in:personal_service,personal_product,branch_sales,fixed_per_service,tiered'],
            'monthly_allowance' => ['nullable', 'numeric', 'min:0'],
            'overtime_eligible' => ['nullable'],
            'overtime_rate' => ['nullable', 'numeric', 'min:0'],
            'overtime_multiplier' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'effective_date' => ['nullable', 'date'],
            'epf_eligible' => ['nullable'],
            'etf_eligible' => ['nullable'],
            'compensation_notes' => ['nullable', 'string', 'max:1000'],
            'stylist_level_id' => ['nullable', \Illuminate\Validation\Rule::exists('stylist_levels', 'id')->where('tenant_id', $tenantId)],
            'individual_premium' => ['nullable', 'numeric', 'min:0'],
            'employment_type' => ['nullable', 'string', 'max:50'],
            'joining_date' => ['nullable', 'date'],
            'working_status' => ['nullable', 'string', 'max:50'],
            'color_code' => ['nullable', 'string', 'max:20'],
            'branch_id' => ['nullable', \Illuminate\Validation\Rule::in($tenantBranchIds)],
            'branches' => ['nullable', 'array'],
            'branches.*' => [\Illuminate\Validation\Rule::in($tenantBranchIds)],
            'primary_branch_id' => ['nullable', \Illuminate\Validation\Rule::in($tenantBranchIds)],
            'commission_type' => ['nullable', 'string', 'in:percentage,fixed'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'commission_amount' => ['nullable', 'numeric', 'min:0'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'services' => ['nullable', 'array'],
            'services.*' => [\Illuminate\Validation\Rule::exists('services', 'id')->where('tenant_id', $tenantId)],
            'service_prices' => ['nullable', 'array'],
            'service_durations' => ['nullable', 'array'],
            'service_premiums' => ['nullable', 'array'],
            'schedules' => ['nullable', 'array'],
        ]);

        if (!empty($validated['phone'])) {
            $validated['phone'] = \App\Services\SriLankanLocalizationService::normalizePhoneNumber($validated['phone']);
        }
        if (!empty($validated['nic'])) {
            $validated['nic'] = strtoupper(trim($validated['nic']));
        }

        $selectedBranches = $validated['branches'] ?? [];
        if (!empty($validated['branch_id']) && !in_array($validated['branch_id'], $selectedBranches)) {
            $selectedBranches[] = $validated['branch_id'];
        }
        $primaryBranchId = $validated['primary_branch_id'] ?? $validated['branch_id'] ?? null;
        if (empty($selectedBranches)) {
            if ($primaryBranchId && in_array($primaryBranchId, $tenantBranchIds)) {
                $selectedBranches = [$primaryBranchId];
            } else {
                $mainBranch = $tenantBranches->firstWhere('is_main_branch', true) ?: $tenantBranches->first();
                $selectedBranches = [$mainBranch->id];
                $primaryBranchId = $mainBranch->id;
            }
        }
        if (!$primaryBranchId || !in_array($primaryBranchId, $selectedBranches)) {
            $primaryBranchId = $selectedBranches[0];
        }

        $staff = DB::transaction(function () use ($tenantId, $validated, $selectedBranches, $primaryBranchId, $request) {
            $staff = Staff::create([
                'tenant_id' => $tenantId,
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'nic' => $validated['nic'] ?? null,
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'job_title' => $validated['job_title'],
                'job_position_id' => $validated['job_position_id'] ?? null,
                'stylist_level_id' => $validated['stylist_level_id'] ?? null,
                'individual_premium' => isset($validated['individual_premium']) ? (float) $validated['individual_premium'] : 0.00,
                'color_code' => $validated['color_code'] ?? '#4F46E5',
                'is_active' => true,
            ]);

            $staff->employee_code = $validated['employee_code'] ?? null;
            $staff->address = $validated['address'] ?? null;
            $staff->city = $validated['city'] ?? null;
            $staff->district = $validated['district'] ?? null;
            $staff->province = $validated['province'] ?? null;
            $staff->postal_code = $validated['postal_code'] ?? null;
            $staff->employment_type = $validated['employment_type'] ?? 'Full-Time';
            $staff->joining_date = $validated['joining_date'] ?? date('Y-m-d');
            $staff->working_status = $validated['working_status'] ?? 'Active';
            $staff->commission_type = $validated['commission_type'] ?? 'percentage';
            $defaultCompanyRate = (new \App\Services\CompanyFinanceSettingsService())->getCommissionRate($tenantId);
            $staff->commission_rate = (isset($validated['commission_rate']) && $validated['commission_rate'] !== null && $validated['commission_rate'] !== '') ? (float) $validated['commission_rate'] : $defaultCompanyRate;
            $staff->commission_amount = isset($validated['commission_amount']) ? (float) $validated['commission_amount'] : 0.00;
            if (!empty($validated['bio'])) {
                $staff->bio = $validated['bio'];
            }
            $staff->save();

            // Save individual employee compensation policy
            $staffService = app(StaffService::class);
            $staffService->saveEmployeeCompensation($tenantId, $staff->id, [
                'job_position_id' => $staff->job_position_id,
                'salary_method' => $validated['salary_method'] ?? 'fixed_salary',
                'basic_salary' => $validated['basic_salary'] ?? 0.00,
                'commission_enabled' => $request->has('commission_enabled') || !empty($validated['commission_enabled']),
                'commission_rate' => $validated['commission_rate'] ?? 0.00,
                'commission_basis' => $validated['commission_basis'] ?? 'personal_service',
                'monthly_allowance' => $validated['monthly_allowance'] ?? 0.00,
                'overtime_eligible' => $request->has('overtime_eligible') || !empty($validated['overtime_eligible']),
                'overtime_rate' => $validated['overtime_rate'] ?? 0.00,
                'overtime_multiplier' => $validated['overtime_multiplier'] ?? 1.50,
                'effective_date' => $validated['effective_date'] ?? now()->toDateString(),
                'epf_eligible' => $request->has('epf_eligible') || (!isset($validated['epf_eligible']) || $validated['epf_eligible']),
                'etf_eligible' => $request->has('etf_eligible') || (!isset($validated['etf_eligible']) || $validated['etf_eligible']),
                'notes' => $validated['compensation_notes'] ?? null,
            ]);

            // 1. Assign branches
            $syncBranches = [];
            foreach ($selectedBranches as $bId) {
                $syncBranches[$bId] = ['is_primary' => ((int)$bId === (int)$primaryBranchId)];
            }
            $staff->branches()->sync($syncBranches);

            // 2. Assign services & service price rules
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
                }
            }
            $staff->services()->sync($serviceSync);

            // 3. Assign Working Schedules
            if (isset($validated['schedules']) && is_array($validated['schedules'])) {
                foreach ($validated['schedules'] as $day => $schedData) {
                    $dayOfWeek = (int) $day;
                    $isWorking = !empty($schedData['is_working']);
                    $startTime = !empty($schedData['start_time']) ? $schedData['start_time'] : '09:00';
                    $endTime = !empty($schedData['end_time']) ? $schedData['end_time'] : '17:30';
                    $breakStart = !empty($schedData['break_start']) ? $schedData['break_start'] : null;
                    $breakEnd = !empty($schedData['break_end']) ? $schedData['break_end'] : null;
                    $breakMin = !empty($schedData['break_minutes']) ? (int) $schedData['break_minutes'] : 0;

                    StaffSchedule::create([
                        'tenant_id' => $tenantId,
                        'staff_id' => $staff->id,
                        'branch_id' => $primaryBranchId,
                        'day_of_week' => $dayOfWeek,
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                        'is_working' => $isWorking,
                        'break_start' => $breakStart,
                        'break_end' => $breakEnd,
                        'break_minutes' => $breakMin,
                    ]);
                }
            } else {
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
            }

            AuditService::log(
                action: 'staff_created',
                entityType: 'Staff',
                entityId: $staff->id,
                oldValues: null,
                newValues: $staff->fresh()->load(['branches', 'stylistLevel'])->toArray(),
                tenantId: $tenantId,
                userId: auth()->id()
            );

            return $staff;
        });

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Staff member '{$staff->full_name}' added successfully.",
                'staff' => $this->formatStaffPayload($staff->fresh()->load(['branches', 'stylistLevel', 'services', 'schedules', 'leaves', 'priceRules'])),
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

        $staff->load(['branches', 'stylistLevel', 'services', 'schedules', 'leaves', 'priceRules', 'jobPosition', 'activeCompensationPolicy']);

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
            : [];
        $branches = Branch::where('tenant_id', $tenantId)->get();

        $stylistLevels = StylistLevel::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $staffService = app(StaffService::class);
        $jobPositions = $staffService->getJobPositions($tenantId);
        $jobPositionTemplates = EmployeeJobPosition::getTemplates();
        $effectiveCompensation = $staff->getEffectiveCompensationPolicy();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'staff' => $this->formatStaffPayload($staff),
                'stylist_levels' => $stylistLevels,
                'branches' => $branches,
                'services' => $services,
                'job_positions' => $jobPositions,
                'effective_compensation' => $effectiveCompensation,
            ]);
        }

        return view('operations.staff-edit', array_merge($ctx, compact(
            'staff',
            'stylistLevels',
            'branches',
            'services',
            'jobPositions',
            'jobPositionTemplates',
            'effectiveCompensation'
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
            'nic' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'employee_code' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'job_title' => ['required', 'string', 'max:100'],
            'job_position_id' => ['nullable', \Illuminate\Validation\Rule::exists('employee_job_positions', 'id')->where('tenant_id', $tenantId)],
            'salary_method' => ['nullable', 'string', 'in:fixed_salary,commission_only,basic_plus_commission'],
            'basic_salary' => ['nullable', 'numeric', 'min:0'],
            'commission_enabled' => ['nullable'],
            'commission_basis' => ['nullable', 'string', 'in:personal_service,personal_product,branch_sales,fixed_per_service,tiered'],
            'monthly_allowance' => ['nullable', 'numeric', 'min:0'],
            'overtime_eligible' => ['nullable'],
            'overtime_rate' => ['nullable', 'numeric', 'min:0'],
            'overtime_multiplier' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'effective_date' => ['nullable', 'date'],
            'epf_eligible' => ['nullable'],
            'etf_eligible' => ['nullable'],
            'compensation_notes' => ['nullable', 'string', 'max:1000'],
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

        if (!empty($validated['phone'])) {
            $validated['phone'] = \App\Services\SriLankanLocalizationService::normalizePhoneNumber($validated['phone']);
        }
        if (!empty($validated['nic'])) {
            $validated['nic'] = strtoupper(trim($validated['nic']));
        }

        DB::transaction(function () use ($staff, $validated, $tenantId, $request) {
            $oldValues = $staff->toArray();
            $isActive = isset($validated['is_active']) ? (bool) $validated['is_active'] : $staff->is_active;

            $staff->fill([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'nic' => $validated['nic'] ?? $staff->nic,
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'job_title' => $validated['job_title'],
                'job_position_id' => $validated['job_position_id'] ?? null,
                'stylist_level_id' => $validated['stylist_level_id'] ?? null,
                'individual_premium' => isset($validated['individual_premium']) ? (float) $validated['individual_premium'] : 0.00,
                'color_code' => $validated['color_code'] ?? ($staff->color_code ?: '#4F46E5'),
                'is_active' => $isActive,
            ]);

            $staff->employee_code = $validated['employee_code'] ?? null;
            $staff->address = $validated['address'] ?? null;
            $staff->city = $validated['city'] ?? null;
            $staff->district = $validated['district'] ?? null;
            $staff->province = $validated['province'] ?? null;
            $staff->postal_code = $validated['postal_code'] ?? null;
            $staff->employment_type = $validated['employment_type'] ?? 'Full-Time';
            if (!empty($validated['joining_date'])) {
                $staff->joining_date = $validated['joining_date'];
            }
            $staff->working_status = $validated['working_status'] ?? ($isActive ? 'Active' : 'Inactive');
            $staff->commission_type = $validated['commission_type'] ?? 'percentage';
            $defaultCompanyRate = (new \App\Services\CompanyFinanceSettingsService())->getCommissionRate($tenantId);
            $staff->commission_rate = (isset($validated['commission_rate']) && $validated['commission_rate'] !== null && $validated['commission_rate'] !== '') ? (float) $validated['commission_rate'] : ($staff->commission_rate ?: $defaultCompanyRate);
            $staff->commission_amount = isset($validated['commission_amount']) ? (float) $validated['commission_amount'] : 0.00;
            if (isset($validated['bio'])) {
                $staff->bio = $validated['bio'];
            }

            $staff->save();

            // Save individual employee compensation policy
            $staffService = app(StaffService::class);
            $staffService->saveEmployeeCompensation($tenantId, $staff->id, [
                'job_position_id' => $staff->job_position_id,
                'salary_method' => $validated['salary_method'] ?? 'fixed_salary',
                'basic_salary' => $validated['basic_salary'] ?? 0.00,
                'commission_enabled' => $request->has('commission_enabled') || !empty($validated['commission_enabled']),
                'commission_rate' => $validated['commission_rate'] ?? 0.00,
                'commission_basis' => $validated['commission_basis'] ?? 'personal_service',
                'monthly_allowance' => $validated['monthly_allowance'] ?? 0.00,
                'overtime_eligible' => $request->has('overtime_eligible') || !empty($validated['overtime_eligible']),
                'overtime_rate' => $validated['overtime_rate'] ?? 0.00,
                'overtime_multiplier' => $validated['overtime_multiplier'] ?? 1.50,
                'effective_date' => $validated['effective_date'] ?? now()->toDateString(),
                'epf_eligible' => $request->has('epf_eligible') || (!isset($validated['epf_eligible']) || $validated['epf_eligible']),
                'etf_eligible' => $request->has('etf_eligible') || (!isset($validated['etf_eligible']) || $validated['etf_eligible']),
                'notes' => $validated['compensation_notes'] ?? null,
            ]);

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
                $bId = $primaryBranch ? $primaryBranch->id : ($staff->branches->first()?->id ?: Branch::where('tenant_id', $tenantId)->value('id'));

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

    public function jobPositions(Request $request, ?StaffService $staffService = null)
    {
        $staffService ??= app(StaffService::class);
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $user = auth()->user();
        $isCompanyAdmin = $user ? ($user->isSuperAdmin() || $user->isCompanyAdmin($tenantId)) : true;
        $canManagePositions = $user ? ($isCompanyAdmin || $user->hasPermission('staff.create', $tenantId) || $user->hasPermission('staff.edit', $tenantId)) : true;

        $positions = $staffService->getJobPositions($tenantId);
        $templates = EmployeeJobPosition::getTemplates();

        $assignedStaff = Staff::where('tenant_id', $tenantId)
            ->with(['jobPosition', 'branches'])
            ->get();

        return view('operations.job-positions', array_merge($ctx, compact(
            'positions',
            'templates',
            'assignedStaff',
            'isCompanyAdmin',
            'canManagePositions'
        )));
    }

    public function storeJobPosition(Request $request, ?StaffService $staffService = null)
    {
        $staffService ??= app(StaffService::class);
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'department' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'salary_method' => ['required', 'string', 'in:fixed_salary,commission_only,basic_plus_commission'],
            'default_basic_salary' => ['required', 'numeric', 'min:0'],
            'commission_enabled' => ['nullable'],
            'default_commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'commission_basis' => ['required', 'string', 'in:personal_service,personal_product,branch_sales,fixed_per_service,tiered'],
            'overtime_eligible' => ['nullable'],
            'overtime_rate_multiplier' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
        ]);

        $validated['commission_enabled'] = $request->has('commission_enabled') || !empty($validated['commission_enabled']);
        $validated['overtime_eligible'] = $request->has('overtime_eligible') || !empty($validated['overtime_eligible']);
        $validated['status'] = $validated['status'] ?? 'active';

        $position = $staffService->saveJobPosition($tenantId, $validated);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Job Position '{$position->name}' created successfully.",
                'position' => $position,
            ]);
        }

        return back()->with('success', "Job Position '{$position->name}' created successfully.");
    }

    public function updateJobPosition(Request $request, EmployeeJobPosition $position, ?StaffService $staffService = null)
    {
        $staffService ??= app(StaffService::class);
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($position->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized company position.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'department' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'salary_method' => ['required', 'string', 'in:fixed_salary,commission_only,basic_plus_commission'],
            'default_basic_salary' => ['required', 'numeric', 'min:0'],
            'commission_enabled' => ['nullable'],
            'default_commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'commission_basis' => ['required', 'string', 'in:personal_service,personal_product,branch_sales,fixed_per_service,tiered'],
            'overtime_eligible' => ['nullable'],
            'overtime_rate_multiplier' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
        ]);

        $validated['commission_enabled'] = $request->has('commission_enabled') || !empty($validated['commission_enabled']);
        $validated['overtime_eligible'] = $request->has('overtime_eligible') || !empty($validated['overtime_eligible']);

        $staffService->saveJobPosition($tenantId, $validated, $position->id);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Job Position '{$position->name}' updated successfully.",
            ]);
        }

        return back()->with('success', "Job Position '{$position->name}' updated successfully.");
    }

    public function destroyJobPosition(Request $request, EmployeeJobPosition $position, ?StaffService $staffService = null)
    {
        $staffService ??= app(StaffService::class);
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($position->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized company position.');
        }

        try {
            $staffService->deleteJobPosition($tenantId, $position->id);
            return back()->with('success', "Job position '{$position->name}' deleted successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function instantiateJobPositionTemplate(Request $request, ?StaffService $staffService = null)
    {
        $staffService ??= app(StaffService::class);
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'template_name' => ['required', 'string'],
        ]);

        try {
            $pos = $staffService->instantiateTemplate($tenantId, $validated['template_name']);
            return back()->with('success', "Standard template '{$pos->name}' activated for your salon.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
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
            'nic' => $st->nic ?? '',
            'employee_code' => $st->employee_code ?: ('EMP-' . str_pad((string)$st->id, 4, '0', STR_PAD_LEFT)),
            'address' => $st->address ?? '',
            'city' => $st->city ?? '',
            'district' => $st->district ?? '',
            'province' => $st->province ?? '',
            'postal_code' => $st->postal_code ?? '',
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
            'primary_branch_id' => $primaryBranch ? $primaryBranch->id : ($st->branches->first()?->id ?: Branch::where('tenant_id', $st->tenant_id)->value('id')),
            'branch_name' => $primaryBranch ? $primaryBranch->name : ($st->branches->first()?->name ?: 'Main Branch'),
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

        $dbBranches = Branch::where('tenant_id', $tenantId)->withCount('staff')->get();
        if ($dbBranches->isNotEmpty()) {
            $ctx['branches'] = $dbBranches->map(function (Branch $b): array {
                return [
                    'id' => $b->id,
                    'tenant_id' => $b->tenant_id,
                    'name' => $b->name,
                    'code' => 'BR-' . $b->id,
                    'address' => $b->address ?? '',
                    'phone' => $b->phone ?? '',
                    'email' => $b->email ?? '',
                    'is_main' => (bool) $b->is_main_branch,
                    'staff_count' => (int) ($b->staff_count ?? 0),
                    'chairs' => 8,
                    'status' => $b->status,
                    'hours' => '08:30 AM - 08:30 PM',
                ];
            })->toArray();
        }

        $staff = Staff::withoutGlobalScopes()->where('tenant_id', $tenantId)->get();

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

    public function updateBranch(Request $request, Branch $branch)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($branch->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized branch access attempt.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $oldValues = $branch->only(['name', 'address', 'phone', 'email']);
        $branch->update($validated);

        AuditService::log(
            action: 'branch_updated',
            entityType: 'Branch',
            entityId: $branch->id,
            oldValues: $oldValues,
            newValues: $validated,
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Branch '{$branch->name}' details updated.");
    }

    public function toggleBranchStatus(Request $request, Branch $branch)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($branch->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized branch access attempt.');
        }

        $newStatus = $branch->status === 'active' ? 'inactive' : 'active';
        $oldStatus = $branch->status;
        $branch->update(['status' => $newStatus]);

        AuditService::log(
            action: $newStatus === 'active' ? 'branch_activated' : 'branch_deactivated',
            entityType: 'Branch',
            entityId: $branch->id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $newStatus],
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Branch '{$branch->name}' is now {$newStatus}.");
    }

    public function roomsResources(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $branchId = $ctx['currentBranch']['id'] ?? null;

        $dbRooms = $branchId
            ? Room::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('branch_id', $branchId)
                ->get()
            : collect();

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
            $rooms = [];
        }

        $resources = $branchId
            ? Resource::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('branch_id', $branchId)
                ->get()
            : collect();

        return view('operations.rooms-resources', array_merge($ctx, compact('rooms', 'resources')));
    }

    public function storeRoom(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $branchId = $request->input('branch_id') ?: ($ctx['currentBranch']['id'] ?? null);
        if (!$branchId || !Branch::where('tenant_id', $tenantId)->where('id', $branchId)->exists()) {
            $branchId = Branch::where('tenant_id', $tenantId)->value('id');
        }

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
        $branchId = $request->input('branch_id') ?: ($ctx['currentBranch']['id'] ?? null);
        if (!$branchId || !Branch::where('tenant_id', $tenantId)->where('id', $branchId)->exists()) {
            $branchId = Branch::where('tenant_id', $tenantId)->value('id');
        }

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
        $branchId = $ctx['currentBranch']['id'] ?? null;

        $dbWaitlist = $branchId
            ? WaitlistEntry::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('branch_id', $branchId)
                ->with(['customer', 'service', 'preferredStaff'])
                ->latest()
                ->get()
            : collect();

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
            $waitlist = [];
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
        $branchId = $request->input('branch_id') ?: ($ctx['currentBranch']['id'] ?? null);
        if (!$branchId || !Branch::where('tenant_id', $tenantId)->where('id', $branchId)->exists()) {
            $branchId = Branch::where('tenant_id', $tenantId)->value('id');
        }

        $validated = $request->validate([
            'customer_id' => ['required', \Illuminate\Validation\Rule::exists('customers', 'id')->where('tenant_id', $tenantId)],
            'service_id' => ['required', \Illuminate\Validation\Rule::exists('services', 'id')->where('tenant_id', $tenantId)],
            'preferred_staff_id' => ['nullable', \Illuminate\Validation\Rule::exists('staff', 'id')->where('tenant_id', $tenantId)],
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
            'name' => [
                'required', 'string', 'max:255',
                \Illuminate\Validation\Rule::unique('packages', 'name')->where('tenant_id', $tenantId),
            ],
            'type' => ['required', 'in:bundle,prepaid'],
            'price' => ['required', 'numeric', 'min:0'],
            'sessions_count' => ['required_if:type,prepaid', 'nullable', 'integer', 'min:1'],
            'validity_days' => ['required_if:type,prepaid', 'nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:1000'],
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => [
                \Illuminate\Validation\Rule::exists('services', 'id')->where('tenant_id', $tenantId)->where('is_active', true),
            ],
        ], [
            'name.unique' => 'A package with this name already exists in your company.',
            'service_ids.required' => 'Please select at least one included service for this package.',
            'service_ids.min' => 'You must include at least one active salon service.',
            'service_ids.*.exists' => 'One or more selected services are invalid or inactive.',
        ]);

        $package = DB::transaction(function () use ($tenantId, $validated) {
            $package = Package::create([
                'tenant_id' => $tenantId,
                'name' => $validated['name'],
                'type' => $validated['type'],
                'price' => $validated['price'],
                'sessions_count' => $validated['type'] === 'prepaid' ? (int) $validated['sessions_count'] : 1,
                'validity_days' => $validated['type'] === 'prepaid' ? (int) $validated['validity_days'] : 365,
                'description' => $validated['description'] ?? null,
                'is_active' => true,
            ]);

            foreach ($validated['service_ids'] as $svcId) {
                PackageItem::create([
                    'tenant_id' => $tenantId,
                    'package_id' => $package->id,
                    'service_id' => $svcId,
                    'quantity' => $validated['type'] === 'prepaid' ? (int) $validated['sessions_count'] : 1,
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

            return $package;
        });

        return back()->with('success', "Package '{$package->name}' created successfully.");
    }

    public function updatePackage(Request $request, Package $package)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($package->tenant_id !== $tenantId) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                \Illuminate\Validation\Rule::unique('packages', 'name')->where('tenant_id', $tenantId)->ignore($package->id),
            ],
            'type' => ['required', 'in:bundle,prepaid'],
            'price' => ['required', 'numeric', 'min:0'],
            'sessions_count' => ['required_if:type,prepaid', 'nullable', 'integer', 'min:1'],
            'validity_days' => ['required_if:type,prepaid', 'nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:1000'],
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => [
                \Illuminate\Validation\Rule::exists('services', 'id')->where('tenant_id', $tenantId)->where('is_active', true),
            ],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'A package with this name already exists in your company.',
            'service_ids.required' => 'Please select at least one included service for this package.',
            'service_ids.min' => 'You must include at least one active salon service.',
        ]);

        DB::transaction(function () use ($package, $tenantId, $validated, $request) {
            $oldValues = $package->toArray();

            $package->update([
                'name' => $validated['name'],
                'type' => $validated['type'],
                'price' => $validated['price'],
                'sessions_count' => $validated['type'] === 'prepaid' ? (int) $validated['sessions_count'] : 1,
                'validity_days' => $validated['type'] === 'prepaid' ? (int) $validated['validity_days'] : 365,
                'description' => $validated['description'] ?? null,
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $package->is_active,
            ]);

            // Synchronize included items
            $package->items()->delete();
            foreach ($validated['service_ids'] as $svcId) {
                PackageItem::create([
                    'tenant_id' => $tenantId,
                    'package_id' => $package->id,
                    'service_id' => $svcId,
                    'quantity' => $validated['type'] === 'prepaid' ? (int) $validated['sessions_count'] : 1,
                ]);
            }

            AuditService::log(
                action: 'package_updated',
                entityType: 'Package',
                entityId: $package->id,
                oldValues: $oldValues,
                newValues: $package->toArray(),
                tenantId: $tenantId,
                userId: auth()->id()
            );
        });

        return back()->with('success', "Package '{$package->name}' updated successfully.");
    }

    public function togglePackageStatus(Request $request, Package $package)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($package->tenant_id !== $tenantId) {
            abort(403);
        }

        $package->update(['is_active' => !$package->is_active]);
        $statusStr = $package->is_active ? 'activated' : 'deactivated';

        AuditService::log(
            action: 'package_status_toggled',
            entityType: 'Package',
            entityId: $package->id,
            oldValues: ['is_active' => !$package->is_active],
            newValues: ['is_active' => $package->is_active],
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Package '{$package->name}' has been {$statusStr}.");
    }

    public function deletePackage(Request $request, Package $package)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($package->tenant_id !== $tenantId) {
            abort(403);
        }

        DB::transaction(function () use ($package) {
            $package->items()->delete();
            $package->delete();
        });

        return back()->with('success', "Package removed successfully.");
    }
}
