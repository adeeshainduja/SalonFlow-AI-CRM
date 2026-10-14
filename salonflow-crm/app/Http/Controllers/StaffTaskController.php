<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\ServiceTask;
use App\Models\Staff;
use App\Models\Tenant;
use App\Services\StaffTaskService;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StaffTaskController extends Controller
{
    public function __construct(
        protected StaffTaskService $staffTaskService = new StaffTaskService()
    ) {}

    protected function getActiveTenant(Request $request): ?Tenant
    {
        $tenantId = session('active_tenant_id')
            ?? session('impersonated_tenant_id')
            ?? TenantContext::getTenantId()
            ?? $request->query('tenant_id');

        if ($tenantId) {
            $t = Tenant::find($tenantId);
            if ($t) {
                return $t;
            }
        }

        if (TenantContext::hasTenant()) {
            return TenantContext::getTenant();
        }

        if (auth()->check()) {
            if (!auth()->user()->isSuperAdmin()) {
                return auth()->user()->tenants()->wherePivot('status', 'active')->first();
            } else {
                return Tenant::where('status', 'active')->first() ?? Tenant::first();
            }
        }

        return null;
    }

    /**
     * Display "My Tasks" interface for stylists and salon staff.
     */
    public function index(Request $request)
    {
        $tenant = $this->getActiveTenant($request);
        if (!$tenant) {
            abort(403, 'No active company found.');
        }

        $user = auth()->user();
        $selectedDate = $request->query('date', now()->toDateString());
        $branchId = session('active_branch_id') ?: Branch::withoutGlobalScopes()->where('tenant_id', $tenant->id)->value('id');

        // Determine staff member: if user is linked to staff, or staff_id passed in query (for managers)
        $staffQuery = Staff::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true);

        $allStaff = $staffQuery->get();

        $currentStaff = null;
        if ($request->has('staff_id')) {
            $currentStaff = $allStaff->firstWhere('id', (int) $request->query('staff_id'));
        }

        if (!$currentStaff && $user->staff) {
            $currentStaff = $user->staff;
        }

        if (!$currentStaff && $allStaff->isNotEmpty()) {
            $currentStaff = $allStaff->first();
        }

        $tasksData = [
            'current' => collect(),
            'upcoming' => collect(),
            'completed' => collect(),
            'cancelled' => collect(),
            'all' => collect(),
        ];

        if ($currentStaff) {
            $tasksData = $this->staffTaskService->getTasksForStaff($currentStaff->id, $selectedDate);
        }

        return view('staff.tasks', [
            'tenant' => $tenant,
            'currentStaff' => $currentStaff,
            'allStaff' => $allStaff,
            'selectedDate' => $selectedDate,
            'tasks' => $tasksData,
        ]);
    }

    /**
     * AJAX: Start a service task.
     */
    public function startTask(Request $request, ServiceTask $task): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        if ($task->tenant_id !== $tenant?->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized tenant task.'], 403);
        }

        try {
            $updatedTask = $this->staffTaskService->startTask($task, auth()->user());

            return response()->json([
                'success' => true,
                'message' => "Task {$task->task_number} started. Stylist status set to Busy.",
                'task' => [
                    'id' => $updatedTask->id,
                    'status' => $updatedTask->status,
                    'actual_start' => $updatedTask->actual_start?->setTimezone(sl_timezone())->format('h:i A'),
                    'staff_status' => $updatedTask->staff?->working_status,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * AJAX: Complete a service task.
     */
    public function completeTask(Request $request, ServiceTask $task): JsonResponse
    {
        $tenant = $this->getActiveTenant($request);
        if ($task->tenant_id !== $tenant?->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized tenant task.'], 403);
        }

        try {
            $updatedTask = $this->staffTaskService->completeTask($task, auth()->user());

            return response()->json([
                'success' => true,
                'message' => "Task {$task->task_number} completed. Stylist status updated.",
                'task' => [
                    'id' => $updatedTask->id,
                    'status' => $updatedTask->status,
                    'actual_end' => $updatedTask->actual_end?->setTimezone(sl_timezone())->format('h:i A'),
                    'staff_status' => $updatedTask->staff?->working_status,
                    'session_status' => $updatedTask->posSession?->status,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
