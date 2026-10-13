<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Staff;
use Illuminate\Support\Collection;

class AppointmentService
{
    /**
     * Retrieve and format appointments for the Calendar view.
     *
     * @param int $tenantId
     * @param int|null $branchId
     * @return array<int, array<string, mixed>>
     */
    public function getCalendarAppointments(int $tenantId, ?int $branchId): array
    {
        $query = Appointment::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->with(['customer', 'services.service', 'services.staff', 'services.room'])
            ->latest('starts_at');

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        $dbAppointments = $query->get();

        return $dbAppointments->map(function (Appointment $apt): array {
            return $this->formatForCalendar($apt);
        })->toArray();
    }

    /**
     * Retrieve and format filtered appointments for the Appointments management view.
     *
     * @param int $tenantId
     * @param int|null $branchId
     * @param string|null $status
     * @param string|null $date
     * @return array<int, array<string, mixed>>
     */
    public function getAppointmentsList(int $tenantId, ?int $branchId = null, ?string $status = null, ?string $date = null): array
    {
        $query = Appointment::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->with(['customer', 'branch', 'services.service', 'services.staff', 'services.room']);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($date) {
            $query->whereDate('starts_at', $date);
        }

        $dbAppointments = $query->latest('starts_at')->get();

        return $dbAppointments->map(function (Appointment $apt): array {
            return $this->formatForList($apt);
        })->toArray();
    }

    /**
     * Format a single appointment for calendar display.
     *
     * @param Appointment $apt
     * @return array<string, mixed>
     */
    public function formatForCalendar(Appointment $apt): array
    {
        $firstSvc = $apt->services->first();
        $staff = $firstSvc?->staff;
        $service = $firstSvc?->service;
        $room = $firstSvc?->room;
        $statusLower = strtolower($apt->status);

        $statusClass = match (true) {
            in_array($statusLower, ['completed', 'confirmed']) => 'success',
            in_array($statusLower, ['in_service', 'checked_in']) => 'info',
            default => 'warning',
        };

        $price = (float) ($firstSvc?->price ?? $service?->price ?? 0);

        return [
            'id' => $apt->id,
            'code' => $apt->appointment_number,
            'customer_name' => $apt->customer ? "{$apt->customer->first_name} {$apt->customer->last_name}" : 'Walk-in Guest',
            'customer_phone' => $apt->customer?->phone ? format_phone($apt->customer->phone) : '',
            'service' => $service?->name ?? 'General Service',
            'service_id' => $service?->id,
            'staff' => $staff ? "{$staff->first_name} {$staff->last_name}" : 'Any Stylist',
            'staff_id' => $staff?->id,
            'room' => $room?->name ?? '',
            'room_id' => $room?->id,
            'price' => format_currency($price),
            'price_raw' => $price,
            'date' => $apt->starts_at ? $apt->starts_at->format('Y-m-d') : date('Y-m-d'),
            'time' => $apt->starts_at ? $apt->starts_at->format('h:i A') : '10:00 AM',
            'hour_slot' => $apt->starts_at ? $apt->starts_at->format('h:00 A') : '10:00 AM',
            'duration' => $firstSvc?->duration_minutes ?? 60,
            'status' => ucfirst(str_replace('_', ' ', $apt->status)),
            'status_raw' => $apt->status,
            'status_class' => $statusClass,
            'notes' => $apt->notes ?? '',
        ];
    }

    /**
     * Format a single appointment for list table display.
     *
     * @param Appointment $apt
     * @return array<string, mixed>
     */
    public function formatForList(Appointment $apt): array
    {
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
            'customer_phone' => $apt->customer?->phone ? format_phone($apt->customer->phone) : 'Unspecified',
            'service' => $service?->name ?? 'Specialist Treatment',
            'room' => $room?->name ?? 'Main Suite',
            'staff' => $staff ? "{$staff->first_name} {$staff->last_name}" : 'Salon Specialist',
            'staff_id' => $staff?->id,
            'date' => $apt->starts_at ? format_date($apt->starts_at) : format_date(now()),
            'raw_date' => $apt->starts_at ? $apt->starts_at->format('Y-m-d') : date('Y-m-d'),
            'time' => $apt->starts_at ? ($apt->starts_at->format('h:i A') . ' - ' . ($apt->ends_at ? $apt->ends_at->format('h:i A') : '')) : '10:00 AM',
            'raw_time' => $apt->starts_at ? $apt->starts_at->format('H:i') : '10:00',
            'notes' => $apt->notes ?? '',
            'duration' => ($firstSvc?->duration_minutes ?? 60) . ' min',
            'price' => $totalPrice,
            'booking_source' => $apt->booking_source ?? 'Reception POS',
            'status' => ucfirst(str_replace('_', ' ', $apt->status)),
            'raw_status' => strtolower($apt->status),
            'status_class' => $statusMap[strtolower($apt->status)] ?? 'info',
        ];
    }
}
