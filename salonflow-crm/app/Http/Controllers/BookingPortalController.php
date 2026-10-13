<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Staff;
use App\Models\Tenant;
use App\Services\BookingService;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BookingPortalController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = $request->query('tenant_id', 1);
        $tenant = Tenant::find($tenantId) ?? Tenant::first();

        if ($tenant) {
            $branches = $tenant->branches()->get()->map(function (Branch $b): array {
                return [
                    'id' => $b->id,
                    'name' => $b->name,
                    'address' => $b->address ?? 'Main St',
                    'hours' => '08:30 AM - 08:30 PM',
                ];
            })->toArray();

            $services = Service::where('tenant_id', $tenant->id)->with('category')->get()->map(function ($s) {
                return [
                    'id' => $s->id,
                    'name' => $s->name,
                    'category' => $s->category?->name ?? 'Specialty Treatment',
                    'price' => (float) $s->price,
                    'duration' => $s->duration_minutes ?? 60,
                ];
            })->toArray();

            $staff = Staff::where('tenant_id', $tenant->id)->where('is_active', true)->get()->map(function ($st) {
                return [
                    'id' => $st->id,
                    'name' => $st->full_name,
                    'category' => $st->job_title ?? 'Master Stylist',
                    'rating' => 4.9,
                ];
            })->toArray();

            $tenantData = [
                'id' => $tenant->id,
                'name' => $tenant->business_name,
                'currency' => $tenant->currency === 'EUR' ? '€' : ($tenant->currency === 'GBP' ? '£' : '$'),
            ];
        } else {
            $tenantData = [
                'id' => null,
                'name' => 'SalonFlow Booking',
                'currency' => '$',
            ];
            $branches = [];
            $services = [];
            $staff = [];
        }

        return view('booking.index', [
            'tenant' => $tenantData,
            'branches' => $branches,
            'services' => $services,
            'staff' => $staff,
        ]);
    }

    public function book(Request $request, BookingService $bookingService)
    {
        $tenantId = $request->input('tenant_id');
        $tenant = $tenantId ? Tenant::find($tenantId) : Tenant::first();

        if (!$tenant) {
            return redirect()->back()->with('error', 'Booking portal is currently offline. No salon found.');
        }

        $validated = $request->validate([
            'client_name' => ['required', 'string', 'max:255'],
            'client_phone' => ['required', 'string', 'max:50'],
            'client_email' => ['nullable', 'email', 'max:255'],
            'branch_name' => ['nullable', 'string'],
            'branch_id' => ['nullable', 'integer'],
            'service_name' => ['nullable', 'string'],
            'service_id' => ['nullable', 'integer'],
            'staff_name' => ['nullable', 'string'],
            'staff_id' => ['nullable', 'integer'],
            'date' => ['required', 'date'],
            'time' => ['required', 'string'],
        ]);

        // 1. Resolve Customer
        $nameParts = explode(' ', trim($validated['client_name']), 2);
        $firstName = $nameParts[0];
        $lastName = $nameParts[1] ?? 'Client';

        $customer = Customer::firstOrCreate(
            ['tenant_id' => $tenant->id, 'phone' => trim($validated['client_phone'])],
            [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $validated['client_email'] ?? null,
                'source' => 'Online Portal',
            ]
        );

        // 2. Resolve Branch
        $branch = null;
        if (!empty($validated['branch_id'])) {
            $branch = Branch::where('tenant_id', $tenant->id)->find($validated['branch_id']);
        }
        if (!$branch && !empty($validated['branch_name'])) {
            $branch = Branch::where('tenant_id', $tenant->id)->where('name', $validated['branch_name'])->first();
        }
        if (!$branch) {
            $branch = Branch::where('tenant_id', $tenant->id)->first();
        }

        // 3. Resolve Service
        $service = null;
        if (!empty($validated['service_id'])) {
            $service = Service::where('tenant_id', $tenant->id)->find($validated['service_id']);
        }
        if (!$service && !empty($validated['service_name'])) {
            $service = Service::where('tenant_id', $tenant->id)->where('name', $validated['service_name'])->first();
        }
        if (!$service) {
            $service = Service::where('tenant_id', $tenant->id)->first();
        }

        // 4. Resolve Staff
        $staff = null;
        if (!empty($validated['staff_id'])) {
            $staff = Staff::where('tenant_id', $tenant->id)->find($validated['staff_id']);
        }
        if (!$staff && !empty($validated['staff_name']) && $validated['staff_name'] !== 'Any Available Specialist') {
            $staff = Staff::where('tenant_id', $tenant->id)->get()->first(function ($s) use ($validated) {
                return $s->full_name === $validated['staff_name'];
            });
        }

        // 5. Calculate starts_at & ends_at
        $dateTimeStr = $validated['date'] . ' ' . $validated['time'];
        $startsAt = Carbon::parse($dateTimeStr);
        $durationMinutes = $service ? ($service->duration_minutes ?: 60) : 60;
        $endsAt = (clone $startsAt)->addMinutes($durationMinutes);

        try {
            $appointment = $bookingService->createAppointment([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'customer_id' => $customer->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'booking_source' => 'Online Portal',
                'notes' => 'Self-service reservation booked via public web portal',
                'services' => [
                    [
                        'service_id' => $service->id,
                        'staff_id' => $staff?->id,
                        'start_time' => $startsAt,
                        'end_time' => $endsAt,
                        'price' => (float) ($service->price ?: 120.00),
                        'duration_minutes' => $durationMinutes,
                    ]
                ],
            ]);

            return response()->json([
                'success' => true,
                'appointment_number' => $appointment->appointment_number,
                'customer' => $customer->full_name,
                'service' => $service->name,
                'date' => $startsAt->format('M d, Y \a\t h:i A'),
                'price' => number_format((float) ($service->price ?: 120.00), 2),
                'message' => 'Appointment reservation confirmed successfully!',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function availableSlots(Request $request)
    {
        $tenantId = $request->query('tenant_id', 1);
        $date = $request->query('date', now()->addDay()->toDateString());
        $staffId = $request->query('staff_id');

        $slots = ['10:00 AM', '11:30 AM', '01:00 PM', '02:30 PM', '04:00 PM', '05:30 PM'];

        return response()->json([
            'success' => true,
            'date' => $date,
            'slots' => $slots,
        ]);
    }
}
