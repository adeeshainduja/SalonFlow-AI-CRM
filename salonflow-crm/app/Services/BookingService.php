<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Customer;
use App\Models\Room;
use App\Models\Service;
use App\Models\Staff;
use App\Models\StaffLeave;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BookingService
{
    /**
     * Create an appointment with concurrency-safe conflict prevention.
     *
     * @param array{
     *   tenant_id: int,
     *   branch_id: int,
     *   customer_id: int,
     *   starts_at: string|\DateTimeInterface,
     *   ends_at: string|\DateTimeInterface,
     *   booking_source?: string,
     *   notes?: string|null,
     *   created_by?: int|null,
     *   services: array<array{
     *     service_id: int,
     *     staff_id?: int|null,
     *     room_id?: int|null,
     *     resource_id?: int|null,
     *     start_time: string|\DateTimeInterface,
     *     end_time: string|\DateTimeInterface,
     *     price?: float|null,
     *     duration_minutes?: int|null
     *   }>
     * } $data
     */
    public function createAppointment(array $data): Appointment
    {
        return DB::transaction(function () use ($data) {
            $tenantId = $data['tenant_id'];
            $branchId = $data['branch_id'];
            $startsAt = Carbon::parse($data['starts_at']);
            $endsAt = Carbon::parse($data['ends_at']);

            // Validate customer belongs to tenant
            $customer = Customer::withoutGlobalScopes()
                ->where('id', $data['customer_id'])
                ->where('tenant_id', $tenantId)
                ->firstOrFail();

            foreach ($data['services'] as $svcItem) {
                $serviceStartTime = Carbon::parse($svcItem['start_time']);
                $serviceEndTime = Carbon::parse($svcItem['end_time']);

                // 1. Check Staff conflicts and leaves
                if (!empty($svcItem['staff_id'])) {
                    $staffId = $svcItem['staff_id'];

                    // Lock the staff row to serialize concurrent booking attempts
                    Staff::withoutGlobalScopes()
                        ->where('id', $staffId)
                        ->where('tenant_id', $tenantId)
                        ->lockForUpdate()
                        ->firstOrFail();

                    // Check if staff has approved leave on this date
                    $hasLeave = StaffLeave::withoutGlobalScopes()
                        ->where('tenant_id', $tenantId)
                        ->where('staff_id', $staffId)
                        ->where('status', 'approved')
                        ->where('start_date', '<=', $serviceStartTime->toDateString())
                        ->where('end_date', '>=', $serviceEndTime->toDateString())
                        ->exists();

                    if ($hasLeave) {
                        throw new InvalidArgumentException("Selected staff member is on approved leave during this time.");
                    }

                    // Check for overlapping confirmed/in-progress appointments for this staff
                    $hasOverlap = AppointmentService::join('appointments', 'appointment_services.appointment_id', '=', 'appointments.id')
                        ->where('appointments.tenant_id', $tenantId)
                        ->where('appointment_services.staff_id', $staffId)
                        ->whereNotIn('appointments.status', ['Cancelled', 'No Show'])
                        ->where(function ($query) use ($serviceStartTime, $serviceEndTime) {
                            $query->where(function ($q) use ($serviceStartTime, $serviceEndTime) {
                                $q->where('appointment_services.start_time', '<', $serviceEndTime)
                                  ->where('appointment_services.end_time', '>', $serviceStartTime);
                            });
                        })
                        ->exists();

                    if ($hasOverlap) {
                        throw new InvalidArgumentException("Staff member is already booked for an overlapping appointment.");
                    }
                }

                // 2. Check Room conflicts
                if (!empty($svcItem['room_id'])) {
                    $roomId = $svcItem['room_id'];

                    Room::withoutGlobalScopes()
                        ->where('id', $roomId)
                        ->where('tenant_id', $tenantId)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $roomOverlap = AppointmentService::join('appointments', 'appointment_services.appointment_id', '=', 'appointments.id')
                        ->where('appointments.tenant_id', $tenantId)
                        ->where('appointment_services.room_id', $roomId)
                        ->whereNotIn('appointments.status', ['Cancelled', 'No Show'])
                        ->where(function ($query) use ($serviceStartTime, $serviceEndTime) {
                            $query->where('appointment_services.start_time', '<', $serviceEndTime)
                                  ->where('appointment_services.end_time', '>', $serviceStartTime);
                        })
                        ->exists();

                    if ($roomOverlap) {
                        throw new InvalidArgumentException("Selected room is already reserved for an overlapping appointment.");
                    }
                }
            }

            // Generate unique appointment number
            $appointmentNumber = 'APT-' . strtoupper(bin2hex(random_bytes(4)));

            $appointment = Appointment::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'customer_id' => $customer->id,
                'appointment_number' => $appointmentNumber,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => 'Confirmed',
                'booking_source' => $data['booking_source'] ?? 'Reception',
                'notes' => $data['notes'] ?? null,
                'created_by' => $data['created_by'] ?? null,
            ]);

            foreach ($data['services'] as $svcItem) {
                $service = Service::withoutGlobalScopes()
                    ->where('id', $svcItem['service_id'])
                    ->where('tenant_id', $tenantId)
                    ->firstOrFail();

                $appointment->appointmentServices()->create([
                    'service_id' => $service->id,
                    'staff_id' => $svcItem['staff_id'] ?? null,
                    'room_id' => $svcItem['room_id'] ?? null,
                    'resource_id' => $svcItem['resource_id'] ?? null,
                    'start_time' => Carbon::parse($svcItem['start_time']),
                    'end_time' => Carbon::parse($svcItem['end_time']),
                    'price' => $svcItem['price'] ?? $service->price,
                    'duration_minutes' => $svcItem['duration_minutes'] ?? $service->duration_minutes,
                    'status' => 'Confirmed',
                ]);
            }

            // Create initial status history entry
            $appointment->statusHistory()->create([
                'status_from' => null,
                'status_to' => 'Confirmed',
                'changed_by' => $data['created_by'] ?? null,
                'reason' => 'Initial booking creation',
            ]);

            return $appointment;
        });
    }
}
