<x-layouts.app>
    <x-slot name="title">Stylist Service Tasks</x-slot>

    <x-page-header title="My Service Tasks & Stylist Workload" subtitle="Real-time execution of customer services, task tracking, and live availability">
        <x-slot name="actions">
            <form method="GET" action="{{ route('staff.tasks.index') }}" class="flex items-center gap-2">
                @if(($canViewOtherStaff ?? false) && $allStaff->isNotEmpty())
                    <label for="staff-picker" class="text-xs font-semibold text-gray-600">Stylist:</label>
                    <select id="staff-picker" name="staff_id" onchange="this.form.submit()" class="text-xs border border-gray-300 rounded-lg px-2.5 py-1.5 bg-white font-medium focus:ring-1 focus:ring-[#161E54]">
                        @if(!$currentStaff)
                            <option value="" selected>-- Select Stylist --</option>
                        @endif
                        @foreach($allStaff as $s)
                            <option value="{{ $s->id }}" {{ $currentStaff?->id === $s->id ? 'selected' : '' }}>
                                {{ $s->full_name }} ({{ ucfirst($s->working_status ?? 'available') }})
                            </option>
                        @endforeach
                    </select>
                @endif
                <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()" class="text-xs border border-gray-300 rounded-lg px-2.5 py-1.5 bg-white font-medium">
            </form>
        </x-slot>
    </x-page-header>

    @if($currentStaff)
        <!-- Stylist Live Status Banner -->
        <div class="mb-6 p-4 rounded-xl border {{ $currentStaff->working_status === 'busy' ? 'bg-amber-50 border-amber-200' : 'bg-emerald-50 border-emerald-200' }} flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-white shadow-sm" style="background-color: {{ $currentStaff->color_code ?: '#161E54' }};">
                    {{ substr($currentStaff->first_name, 0, 1) }}{{ substr($currentStaff->last_name, 0, 1) }}
                </div>
                <div>
                    <h3 class="text-sm font-bold text-gray-900">{{ $currentStaff->full_name }}</h3>
                    <p class="text-xs text-gray-500">{{ $currentStaff->job_title ?: 'Professional Stylist' }} • {{ $currentStaff->stylistLevel?->name ?? 'Senior' }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-semibold text-gray-600">Current Work Status:</span>
                <span id="staff-status-pill" class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider {{ $currentStaff->working_status === 'busy' ? 'bg-amber-500 text-white animate-pulse' : 'bg-emerald-600 text-white' }}">
                    ● {{ ucfirst($currentStaff->working_status ?? 'available') }}
                </span>
            </div>
        </div>

        <!-- Task Stats Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
            <div class="salon-card p-3.5 border-l-4 border-amber-500">
                <span class="text-xs text-gray-500 font-medium">In Progress</span>
                <p class="text-xl font-bold text-amber-600 mt-1" id="stat-in-progress">{{ $tasks['current']->count() }}</p>
            </div>
            <div class="salon-card p-3.5 border-l-4 border-blue-500">
                <span class="text-xs text-gray-500 font-medium">Upcoming Scheduled</span>
                <p class="text-xl font-bold text-blue-600 mt-1" id="stat-upcoming">{{ $tasks['upcoming']->count() }}</p>
            </div>
            <div class="salon-card p-3.5 border-l-4 border-emerald-500">
                <span class="text-xs text-gray-500 font-medium">Completed Today</span>
                <p class="text-xl font-bold text-emerald-600 mt-1" id="stat-completed">{{ $tasks['completed']->count() }}</p>
            </div>
            <div class="salon-card p-3.5 border-l-4 border-gray-400">
                <span class="text-xs text-gray-500 font-medium">Total Assigned</span>
                <p class="text-xl font-bold text-gray-800 mt-1">{{ $tasks['all']->count() }}</p>
            </div>
        </div>

        <!-- SECTION 1: ACTIVE / IN PROGRESS TASK -->
        @if($tasks['current']->isNotEmpty())
            <div class="mb-6">
                <div class="flex items-center gap-2 mb-3">
                    <span class="w-3 h-3 rounded-full bg-amber-500 animate-ping"></span>
                    <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wider">Current Service in Progress</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($tasks['current'] as $task)
                        <div class="salon-card p-4 border-2 border-amber-400 bg-amber-50/40 relative">
                            <div class="flex items-start justify-between">
                                <div>
                                    <span class="text-[10px] font-mono font-bold bg-amber-100 text-amber-800 px-2 py-0.5 rounded">
                                        {{ $task->task_number }}
                                    </span>
                                    <h4 class="text-base font-bold text-gray-900 mt-1">{{ $task->service?->name ?? 'Custom Service' }}</h4>
                                    <p class="text-xs text-gray-600 mt-0.5">
                                        Client: <strong class="text-gray-900">{{ $task->customer?->full_name ?? 'Walk-in Guest' }}</strong>
                                        @if($task->customer?->phone)
                                            <span class="font-mono text-gray-500">({{ $task->customer->phone }})</span>
                                        @endif
                                    </p>
                                </div>
                                <span class="px-2.5 py-1 rounded text-xs font-bold bg-amber-500 text-white">
                                    IN SERVICE
                                </span>
                            </div>

                            <div class="mt-4 pt-3 border-t border-amber-200/60 grid grid-cols-3 gap-2 text-xs text-gray-600">
                                <div>
                                    <span class="text-[10px] text-gray-400 block">Started</span>
                                    <strong class="text-gray-900 font-mono">{{ $task->actual_start?->setTimezone(sl_timezone())->format('h:i A') ?? 'Just now' }}</strong>
                                </div>
                                <div>
                                    <span class="text-[10px] text-gray-400 block">Est. Duration</span>
                                    <strong class="text-gray-900">{{ $task->duration_minutes }} mins</strong>
                                </div>
                                <div>
                                    <span class="text-[10px] text-gray-400 block">Session</span>
                                    <strong class="text-[#161E54] font-mono text-[11px]">{{ $task->posSession?->session_number }}</strong>
                                </div>
                            </div>

                            <div class="mt-4 flex items-center justify-end">
                                <button type="button" onclick="completeServiceTask({{ $task->id }})"
                                        class="py-2 px-4 rounded-lg text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition-colors shadow-xs flex items-center gap-1.5">
                                    <span>✓ Finish Service & Mark Available</span>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- SECTION 2: UPCOMING SCHEDULED TASKS -->
        <div class="mb-6">
            <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider mb-3 flex items-center gap-2">
                <span>Upcoming Scheduled Tasks ({{ $tasks['upcoming']->count() }})</span>
            </h3>
            @if($tasks['upcoming']->isEmpty())
                <div class="salon-card p-6 text-center text-xs text-gray-400">
                    No upcoming services queued for this stylist today.
                </div>
            @else
                <div class="salon-card overflow-hidden">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-gray-50 text-gray-600 font-bold uppercase tracking-wider text-[10px] border-b border-gray-200">
                            <tr>
                                <th class="p-3">Task ID</th>
                                <th class="p-3">Customer</th>
                                <th class="p-3">Service</th>
                                <th class="p-3">Scheduled Time</th>
                                <th class="p-3">Duration</th>
                                <th class="p-3">Session</th>
                                <th class="p-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($tasks['upcoming'] as $task)
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="p-3 font-mono font-bold text-gray-800">{{ $task->task_number }}</td>
                                    <td class="p-3 font-medium text-gray-900">{{ $task->customer?->full_name ?? 'Walk-in Guest' }}</td>
                                    <td class="p-3 font-bold text-gray-800">{{ $task->service?->name ?? 'Service' }}</td>
                                    <td class="p-3 font-mono text-gray-600">
                                        {{ $task->scheduled_start?->setTimezone(sl_timezone())->format('h:i A') }} - {{ $task->scheduled_end?->setTimezone(sl_timezone())->format('h:i A') }}
                                    </td>
                                    <td class="p-3 text-gray-600">{{ $task->duration_minutes }}m</td>
                                    <td class="p-3 font-mono text-indigo-700 text-[11px]">{{ $task->posSession?->session_number }}</td>
                                    <td class="p-3 text-right">
                                        <button type="button" onclick="startServiceTask({{ $task->id }})"
                                                class="py-1 px-3 bg-[#161E54] hover:opacity-90 text-white font-bold rounded text-xs transition-opacity shadow-2xs">
                                            Start Service →
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- SECTION 3: COMPLETED TASKS TODAY -->
        <div>
            <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider mb-3">
                Completed Tasks ({{ $tasks['completed']->count() }})
            </h3>
            @if($tasks['completed']->isEmpty())
                <div class="salon-card p-6 text-center text-xs text-gray-400">
                    No services completed yet today.
                </div>
            @else
                <div class="salon-card overflow-hidden">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-gray-50 text-gray-600 font-bold uppercase tracking-wider text-[10px] border-b border-gray-200">
                            <tr>
                                <th class="p-3">Task ID</th>
                                <th class="p-3">Customer</th>
                                <th class="p-3">Service</th>
                                <th class="p-3">Started</th>
                                <th class="p-3">Finished</th>
                                <th class="p-3">Session Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($tasks['completed'] as $task)
                                <tr class="hover:bg-gray-50 text-gray-600">
                                    <td class="p-3 font-mono text-gray-700">{{ $task->task_number }}</td>
                                    <td class="p-3 font-medium text-gray-900">{{ $task->customer?->full_name ?? 'Guest' }}</td>
                                    <td class="p-3 font-semibold text-gray-800">{{ $task->service?->name ?? 'Service' }}</td>
                                    <td class="p-3 font-mono">{{ $task->actual_start?->setTimezone(sl_timezone())->format('h:i A') }}</td>
                                    <td class="p-3 font-mono text-emerald-700 font-bold">{{ $task->actual_end?->setTimezone(sl_timezone())->format('h:i A') }}</td>
                                    <td class="p-3">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $task->posSession?->status === 'ready_for_payment' ? 'bg-amber-100 text-amber-800' : ($task->posSession?->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-700') }}">
                                            {{ str_replace('_', ' ', $task->posSession?->status ?? 'in_service') }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @else
        @if(($canViewOtherStaff ?? false) && $allStaff->isNotEmpty())
            <div class="salon-card p-12 text-center text-gray-500 text-xs space-y-3">
                <div class="w-12 h-12 mx-auto rounded-full bg-indigo-50 text-indigo-900 flex items-center justify-center text-xl">
                    👥
                </div>
                <h4 class="text-sm font-bold text-gray-900">Administrator / Manager Workload Overview</h4>
                <p class="max-w-md mx-auto text-gray-500">
                    You are viewing the task queue as an administrator or manager. Please select a stylist from the dropdown above to view and monitor their active, scheduled, and completed service tasks.
                </p>
            </div>
        @else
            <div class="salon-card p-12 text-center text-gray-500 text-xs space-y-3">
                <div class="w-12 h-12 mx-auto rounded-full bg-gray-100 text-gray-400 flex items-center justify-center text-xl">
                    📋
                </div>
                <h4 class="text-sm font-bold text-gray-800">No Stylist Profile Found</h4>
                <p class="max-w-md mx-auto text-gray-500">
                    Your user account is not currently assigned to an active stylist or staff profile in this salon company. If you are an active employee, please request your salon administrator to link your profile in Staff Management.
                </p>
            </div>
        @endif
    @endif

    <script>
        function startServiceTask(taskId) {
            fetch(`/staff/tasks/${taskId}/start`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert(data.message || 'Error starting service task');
                }
            })
            .catch(err => {
                console.error(err);
                alert('Network error communicating with server.');
            });
        }

        function completeServiceTask(taskId) {
            fetch(`/staff/tasks/${taskId}/complete`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert(data.message || 'Error completing service task');
                }
            })
            .catch(err => {
                console.error(err);
                alert('Network error communicating with server.');
            });
        }
    </script>
</x-layouts.app>
