<?php

namespace App\Services;

use App\Models\PosSession;
use App\Models\ServiceTask;
use App\Models\SessionChangeLog;
use App\Models\Staff;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class StaffTaskService
{
    /**
     * Start a service task.
     * Transitions task to 'in_progress', marks staff 'busy'.
     */
    public function startTask(ServiceTask $task, ?User $user = null): ServiceTask
    {
        return DB::transaction(function () use ($task, $user) {
            $task = ServiceTask::withoutGlobalScopes()
                ->where('id', $task->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($task->status === 'completed') {
                throw new RuntimeException("Task {$task->task_number} is already completed.");
            }

            if ($task->status === 'cancelled') {
                throw new RuntimeException("Cannot start a cancelled task.");
            }

            $task->update([
                'status' => 'in_progress',
                'actual_start' => now(),
            ]);

            // Update line item status
            if ($task->posSessionItem) {
                $task->posSessionItem->update(['status' => 'in_progress']);
            }

            // Set staff to busy
            if ($task->staff_id) {
                $staff = Staff::withoutGlobalScopes()->find($task->staff_id);
                if ($staff) {
                    $staff->update(['working_status' => 'busy']);
                }
            }

            // Update parent session to in_service if not already
            $session = $task->posSession;
            if ($session && in_array($session->status, ['draft', 'confirmed'])) {
                $session->update([
                    'status' => 'in_service',
                    'started_at' => $session->started_at ?: now(),
                ]);
            }

            SessionChangeLog::create([
                'tenant_id' => $task->tenant_id,
                'pos_session_id' => $task->pos_session_id,
                'user_id' => $user?->id,
                'action' => 'status_changed',
                'description' => "Task {$task->task_number} ({$task->service->name}) started by " . ($task->staff?->full_name ?? 'staff') . ". Staff status: Busy.",
                'created_at' => now(),
            ]);

            return $task->fresh(['staff', 'service', 'customer', 'posSession']);
        });
    }

    /**
     * Complete a service task.
     * Sets actual_end, checks other staff tasks, toggles staff to 'available'.
     * If all session tasks are done, marks session 'ready_for_payment'!
     */
    public function completeTask(ServiceTask $task, ?User $user = null): ServiceTask
    {
        return DB::transaction(function () use ($task, $user) {
            $task = ServiceTask::withoutGlobalScopes()
                ->where('id', $task->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($task->status === 'completed') {
                return $task;
            }

            $task->update([
                'status' => 'completed',
                'actual_start' => $task->actual_start ?: now(),
                'actual_end' => now(),
            ]);

            // Update line item
            if ($task->posSessionItem) {
                $task->posSessionItem->update(['status' => 'completed']);
            }

            // Recalculate staff availability immediately (independent of billing!)
            if ($task->staff_id) {
                $this->recalculateStaffAvailability($task->staff_id);
            }

            // Check if all tasks for the session are now completed
            $session = $task->posSession;
            if ($session) {
                if ($session->areAllServicesCompleted()) {
                    $session->update(['status' => 'ready_for_payment']);

                    SessionChangeLog::create([
                        'tenant_id' => $session->tenant_id,
                        'pos_session_id' => $session->id,
                        'user_id' => $user?->id,
                        'action' => 'status_changed',
                        'description' => "All services completed for session {$session->session_number}. Status updated to Ready for Payment.",
                        'new_values' => ['status' => 'ready_for_payment'],
                        'created_at' => now(),
                    ]);
                }
            }

            return $task->fresh(['staff', 'service', 'customer', 'posSession']);
        });
    }

    /**
     * Recalculate staff availability based on current in-progress tasks.
     * If no active in-progress task, sets working_status to 'available'.
     */
    public function recalculateStaffAvailability(int $staffId): void
    {
        $staff = Staff::withoutGlobalScopes()->find($staffId);
        if (!$staff) return;

        $hasActiveTask = ServiceTask::withoutGlobalScopes()
            ->where('staff_id', $staffId)
            ->where('status', 'in_progress')
            ->exists();

        $staff->update([
            'working_status' => $hasActiveTask ? 'busy' : 'available',
        ]);
    }

    /**
     * Determine if a staff member is currently busy on an active task.
     */
    public function isStaffCurrentlyBusy(int $staffId): bool
    {
        $staff = Staff::withoutGlobalScopes()->find($staffId);
        return $staff && $staff->working_status === 'busy';
    }

    /**
     * Check and prevent double-booking for a staff member.
     */
    public function validateNoConflict(int $tenantId, int $staffId, mixed $start, mixed $end, ?int $excludeTaskId = null): void
    {
        $startDt = $start instanceof Carbon ? $start : Carbon::parse($start);
        $endDt = $end instanceof Carbon ? $end : Carbon::parse($end);

        $query = ServiceTask::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('staff_id', $staffId)
            ->whereIn('status', ['scheduled', 'in_progress'])
            ->where(function ($q) use ($startDt, $endDt) {
                $q->where(function ($sub) use ($startDt, $endDt) {
                    $sub->where('scheduled_start', '<', $endDt)
                        ->where('scheduled_end', '>', $startDt);
                });
            });

        if ($excludeTaskId) {
            $query->where('id', '!=', $excludeTaskId);
        }

        $conflict = $query->first();

        if ($conflict) {
            $staff = Staff::withoutGlobalScopes()->find($staffId);
            $staffName = $staff ? $staff->full_name : "Staff #{$staffId}";
            throw new InvalidArgumentException(
                "Double booking detected: {$staffName} is already assigned to task {$conflict->task_number} between " .
                $conflict->scheduled_start?->format('h:i A') . " and " . $conflict->scheduled_end?->format('h:i A') . "."
            );
        }
    }

    /**
     * Get tasks assigned to a specific staff member grouped by category.
     */
    public function getTasksForStaff(int $staffId, ?string $date = null): array
    {
        $targetDate = $date ? Carbon::parse($date)->toDateString() : now()->toDateString();

        $tasks = ServiceTask::withoutGlobalScopes()
            ->where('staff_id', $staffId)
            ->with(['service', 'customer', 'posSession'])
            ->whereDate('scheduled_start', $targetDate)
            ->orderBy('scheduled_start')
            ->get();

        return [
            'current' => $tasks->where('status', 'in_progress')->values(),
            'upcoming' => $tasks->where('status', 'scheduled')->values(),
            'completed' => $tasks->where('status', 'completed')->values(),
            'cancelled' => $tasks->where('status', 'cancelled')->values(),
            'all' => $tasks,
        ];
    }
}
