<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Roles & Permissions</x-slot>

    <!-- Clean Header & Action Controls -->
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-gray-900 tracking-tight">Roles & Permissions</h1>
            <p class="text-xs text-gray-500 mt-0.5">Configure access capabilities and operational modules for {{ $currentTenant['name'] }}</p>
        </div>
        <div class="flex items-center gap-2">
            @if($canCreateRoles)
                <button type="button" onclick="window.openModal('create-role-modal')" class="btn-primary text-xs flex items-center gap-1.5 cursor-pointer" style="background-color: #161E54;">
                    <x-icon name="plus" class="w-3.5 h-3.5" /> Add Role
                </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span>✅</span>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 font-bold">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span>⚠️</span>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-900 font-bold">&times;</button>
        </div>
    @endif

    @if($errors->any())
        <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs">
            <p class="font-bold mb-1">Please correct the following errors:</p>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Role Selection & Management Control Bar -->
    <div class="salon-card p-4 mb-5 bg-white border border-gray-200">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <label for="role-switcher" class="text-xs font-bold text-gray-700 whitespace-nowrap">Select Role:</label>
                <div class="relative min-w-[240px]">
                    <select id="role-switcher"
                            onchange="window.location.href = '{{ route('admin.roles') }}?role_id=' + this.value"
                            class="w-full text-xs font-semibold text-gray-900 bg-gray-50 border border-gray-300 rounded-lg py-2 pl-3 pr-8 focus:ring-1 focus:ring-[#161E54] focus:border-[#161E54] cursor-pointer">
                        @foreach($roles as $r)
                            <option value="{{ $r['id'] }}" {{ ($activeRole && $activeRole['id'] === $r['id']) ? 'selected' : '' }}>
                                {{ $r['name'] }} ({{ $r['users_count'] }} {{ Str::plural('user', $r['users_count']) }}) - {{ ucfirst($r['status']) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if($activeRole)
                    <div class="flex items-center gap-2">
                        <span class="text-[11px] font-semibold px-2 py-0.5 rounded {{ $activeRole['status'] === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-gray-100 text-gray-600' }}">
                            {{ ucfirst($activeRole['status']) }}
                        </span>
                        @if($activeRole['is_system'])
                            <span class="text-[11px] bg-blue-50 text-blue-700 border border-blue-200 px-2 py-0.5 rounded font-medium">System Template</span>
                        @else
                            <span class="text-[11px] bg-purple-50 text-purple-700 border border-purple-200 px-2 py-0.5 rounded font-medium">Custom Role</span>
                        @endif
                        @if(!empty($activeRole['branch_name']))
                            <span class="text-[11px] text-indigo-700 bg-indigo-50 border border-indigo-200 px-2 py-0.5 rounded">
                                📍 {{ $activeRole['branch_name'] }}
                            </span>
                        @endif
                        <span class="text-xs text-gray-500">
                            • {{ $activeRole['users_count'] }} assigned {{ Str::plural('user', $activeRole['users_count']) }}
                        </span>
                    </div>
                @endif
            </div>

            <!-- Role Action Controls for Active Role -->
            @if($activeRole)
                <div class="flex items-center gap-2 self-start md:self-auto">
                    @if($canManageRoles)
                        <!-- Edit Details -->
                        <button type="button"
                                onclick="openEditRoleModal({{ json_encode($activeRole) }})"
                                class="btn-secondary text-xs py-1.5 px-3 flex items-center gap-1.5"
                                title="Edit Role Details">
                            <x-icon name="edit" class="w-3.5 h-3.5" /> Edit Details
                        </button>

                        <!-- Duplicate Role -->
                        <form method="POST" action="{{ route('admin.roles.duplicate', $activeRole['id']) }}" class="inline" onsubmit="return confirm('Duplicate role \'{{ $activeRole['name'] }}\'?');">
                            @csrf
                            <button type="submit"
                                    class="btn-secondary text-xs py-1.5 px-3 flex items-center gap-1.5 text-gray-700 hover:text-indigo-600"
                                    title="Duplicate Role">
                                <x-icon name="copy" class="w-3.5 h-3.5" /> Duplicate
                            </button>
                        </form>

                        <!-- Toggle Status -->
                        @if(!$activeRole['is_system'] || $activeRole['slug'] !== 'Salon Owner')
                            <form method="POST" action="{{ route('admin.roles.toggle-status', $activeRole['id']) }}" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="btn-secondary text-xs py-1.5 px-3 flex items-center gap-1.5 {{ $activeRole['status'] === 'active' ? 'text-amber-700 hover:bg-amber-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                                    @if($activeRole['status'] === 'active')
                                        Deactivate
                                    @else
                                        Activate
                                    @endif
                                </button>
                            </form>
                        @endif
                    @endif

                    @if($canDeleteRoles && !$activeRole['is_system'] && $activeRole['slug'] !== 'Salon Owner' && $activeRole['slug'] !== 'super_admin')
                        <!-- Delete Custom Role -->
                        <button type="button"
                                onclick="confirmDeleteRole({{ $activeRole['id'] }}, '{{ addslashes($activeRole['name']) }}', {{ $activeRole['users_count'] }})"
                                class="btn-secondary text-xs py-1.5 px-3 flex items-center gap-1.5 text-rose-600 hover:bg-rose-50 border-rose-200"
                                title="Delete Custom Role">
                            <x-icon name="trash" class="w-3.5 h-3.5 text-rose-600" /> Delete
                        </button>
                    @endif
                </div>
            @endif
        </div>

        @if($activeRole && !empty($activeRole['description']))
            <p class="text-xs text-gray-500 mt-2.5 pt-2.5 border-t border-gray-100">
                <span class="font-medium text-gray-700">Description:</span> {{ $activeRole['description'] }}
            </p>
        @endif
    </div>

    <!-- Functional Capability Matrix Grid for Active Role -->
    @if($activeRole)
        <div class="salon-card overflow-hidden">
            <!-- Matrix Control Bar -->
            <div class="p-4 bg-white border-b border-gray-200 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-gray-900">Module Capabilities: <span class="text-[#161E54]">{{ $activeRole['name'] }}</span></h3>
                    <p class="text-xs text-gray-500 mt-0.5">Define granular module permissions granted to members assigned to this role.</p>
                </div>

                @if($canManageRoles)
                    <!-- Matrix Actions: Select All, Clear All, Save Permissions -->
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="toggleAllMatrixCheckboxes(true)" class="btn-secondary text-xs py-1.5 px-3">
                            Select All
                        </button>
                        <button type="button" onclick="toggleAllMatrixCheckboxes(false)" class="btn-secondary text-xs py-1.5 px-3">
                            Clear All
                        </button>
                        <button type="button" onclick="document.getElementById('permission-matrix-form').submit()" class="btn-primary text-xs py-1.5 px-4 shadow-sm" style="background-color: #161E54;">
                            💾 Save Permissions
                        </button>
                    </div>
                @else
                    <div class="text-[11px] font-medium text-amber-700 bg-amber-50 border border-amber-200 px-3 py-1.5 rounded-lg flex items-center gap-1.5">
                        <span>🔒</span> Read-Only View: Your role does not grant permission to modify role capabilities.
                    </div>
                @endif
            </div>

            <!-- Permission Table Form -->
            <form id="permission-matrix-form" method="POST" action="{{ route('admin.roles.permissions.update', $activeRole['id']) }}">
                @csrf
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                            <tr>
                                <th class="px-5 py-3 w-1/3">Module / Function</th>
                                <th class="px-4 py-3 text-center">View</th>
                                <th class="px-4 py-3 text-center">Create</th>
                                <th class="px-4 py-3 text-center">Edit</th>
                                <th class="px-4 py-3 text-center">Delete</th>
                                <th class="px-4 py-3 text-center">Export</th>
                                <th class="px-4 py-3 text-center">Approve</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-gray-700">
                            @foreach($matrix as $category => $modules)
                                <!-- Category Banner -->
                                <tr class="bg-gray-100/70 font-bold text-gray-900">
                                    <td colspan="7" class="px-5 py-2 text-[11px] uppercase tracking-wider text-[#161E54]">
                                        📁 {{ $category }}
                                    </td>
                                </tr>

                                @foreach($modules as $moduleKey => $info)
                                    <tr class="hover:bg-gray-50/60 transition-colors">
                                        <td class="px-5 py-2.5 font-medium text-gray-900 pl-8">
                                            <div class="flex items-center justify-between pr-4">
                                                <span>{{ $info['label'] }}</span>
                                                @if($canManageRoles)
                                                    <button type="button"
                                                            onclick="toggleRowPermissions('{{ $moduleKey }}')"
                                                            class="text-[10px] text-gray-400 hover:text-indigo-600 font-mono transition-colors"
                                                            title="Toggle all for this row">
                                                        Toggle Row
                                                    </button>
                                                @endif
                                            </div>
                                        </td>

                                        @foreach(['view', 'create', 'edit', 'delete', 'export', 'approve'] as $action)
                                            <td class="px-4 py-2.5 text-center">
                                                @if(in_array($action, $info['actions']))
                                                    @php
                                                        $permKey = "{$moduleKey}.{$action}";
                                                        $isChecked = in_array($permKey, $activeRole['permissions']);
                                                    @endphp
                                                    <input type="checkbox"
                                                           name="permissions[]"
                                                           value="{{ $permKey }}"
                                                           data-row="{{ $moduleKey }}"
                                                           class="perm-matrix-checkbox rounded border-gray-300 text-[#161E54] focus:ring-[#161E54] cursor-pointer w-4 h-4"
                                                           {{ $isChecked ? 'checked' : '' }}
                                                           {{ ($activeRole['slug'] === 'Salon Owner') ? 'checked' : '' }}
                                                           {{ !$canManageRoles ? 'disabled' : '' }}>
                                                @else
                                                    <span class="text-gray-300 font-mono select-none">—</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($canManageRoles)
                    <!-- Footer Action Bar -->
                    <div class="p-4 bg-gray-50 border-t border-gray-200 flex items-center justify-between">
                        <span class="text-xs text-gray-500">Changes take effect immediately upon saving. Sessions will enforce updated access safely.</span>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('admin.roles') }}" class="btn-secondary text-xs">Cancel</a>
                            <button type="submit" class="btn-primary text-xs py-1.5 px-4" style="background-color: #161E54;">
                                💾 Save Permissions
                            </button>
                        </div>
                    </div>
                @endif
            </form>
        </div>
    @endif

    @if($canCreateRoles)
        <!-- Modal 1: Create Role Modal -->
        <x-modal id="create-role-modal" title="Add Company Role" maxWidth="max-w-md" subtitle="Create a customized role template scoped to your company">
            <form method="POST" action="{{ route('admin.roles.store') }}" class="space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Role Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" required placeholder="e.g. Inventory Manager, Junior Stylist"
                           class="w-full border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-[#161E54]">
                </div>

                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Description</label>
                    <textarea name="description" rows="2" placeholder="Describe duties and permitted operational scope"
                              class="w-full border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-[#161E54]"></textarea>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Role Status <span class="text-rose-500">*</span></label>
                        <select name="status" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-[#161E54]">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Branch Scope</label>
                        <select name="branch_id" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-[#161E54]">
                            <option value="">All Branches</option>
                            @foreach($availableBranches as $b)
                                <option value="{{ $b->id }}">{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pt-3 border-t border-gray-100 flex justify-end gap-2">
                    <button type="button" onclick="window.closeModal('create-role-modal')" class="btn-secondary text-xs">Cancel</button>
                    <button type="submit" class="btn-primary text-xs" style="background-color: #161E54;">Create Role</button>
                </div>
            </form>
        </x-modal>
    @endif

    @if($canManageRoles)
        <!-- Modal 2: Edit Role Modal -->
        <x-modal id="edit-role-modal" title="Edit Company Role" maxWidth="max-w-md" subtitle="Modify role details, status, and branch scope">
            <form id="edit-role-form" method="POST" action="" class="space-y-3.5 text-xs">
                @csrf
                @method('PUT')
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Role Name <span class="text-rose-500">*</span></label>
                    <input type="text" id="edit-role-name" name="name" required
                           class="w-full border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-[#161E54]">
                    <p id="edit-role-system-warning" class="text-[10px] text-amber-600 mt-1 hidden">Note: System template names cannot be renamed.</p>
                </div>

                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Description</label>
                    <textarea id="edit-role-description" name="description" rows="2"
                              class="w-full border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-[#161E54]"></textarea>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Role Status <span class="text-rose-500">*</span></label>
                        <select id="edit-role-status" name="status" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-[#161E54]">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Branch Scope</label>
                        <select id="edit-role-branch" name="branch_id" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-[#161E54]">
                            <option value="">All Branches</option>
                            @foreach($availableBranches as $b)
                                <option value="{{ $b->id }}">{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pt-3 border-t border-gray-100 flex justify-end gap-2">
                    <button type="button" onclick="window.closeModal('edit-role-modal')" class="btn-secondary text-xs">Cancel</button>
                    <button type="submit" class="btn-primary text-xs" style="background-color: #161E54;">Save Changes</button>
                </div>
            </form>
        </x-modal>
    @endif

    @if($canDeleteRoles)
        <!-- Modal 3: Delete Role Confirmation Modal -->
        <x-modal id="delete-role-modal" title="Delete Custom Role" maxWidth="max-w-md" subtitle="Permanently remove eligible custom company role">
            <form id="delete-role-form" method="POST" action="" class="space-y-3.5 text-xs">
                @csrf
                @method('DELETE')
                <div class="p-3 bg-rose-50 border border-rose-200 rounded-lg text-rose-800">
                    <p class="font-bold mb-1">Are you sure you want to delete <span id="delete-role-name"></span>?</p>
                    <p id="delete-role-affected-warning" class="text-xs"></p>
                </div>

                <p class="text-gray-500">
                    Protected system roles and roles with active assigned users cannot be deleted. All transaction, financial, and activity records will be preserved.
                </p>

                <div class="pt-3 border-t border-gray-100 flex justify-end gap-2">
                    <button type="button" onclick="window.closeModal('delete-role-modal')" class="btn-secondary text-xs">Cancel</button>
                    <button type="submit" id="delete-role-submit-btn" class="btn-danger text-xs">Delete Role</button>
                </div>
            </form>
        </x-modal>
    @endif

    <script>
        function toggleAllMatrixCheckboxes(state) {
            document.querySelectorAll('.perm-matrix-checkbox:not(:disabled)').forEach(cb => {
                cb.checked = state;
            });
        }

        function toggleRowPermissions(rowKey) {
            const boxes = document.querySelectorAll('.perm-matrix-checkbox[data-row="' + rowKey + '"]:not(:disabled)');
            if (boxes.length === 0) return;
            const anyChecked = Array.from(boxes).some(cb => cb.checked);
            boxes.forEach(cb => cb.checked = !anyChecked);
        }

        function openEditRoleModal(role) {
            const form = document.getElementById('edit-role-form');
            if (!form) return;
            form.action = '{{ url('/admin/roles') }}/' + role.id;
            const nameInput = document.getElementById('edit-role-name');
            nameInput.value = role.name;
            const warning = document.getElementById('edit-role-system-warning');

            if (role.is_system) {
                nameInput.readOnly = true;
                nameInput.classList.add('bg-gray-100');
                if (warning) warning.classList.remove('hidden');
            } else {
                nameInput.readOnly = false;
                nameInput.classList.remove('bg-gray-100');
                if (warning) warning.classList.add('hidden');
            }

            document.getElementById('edit-role-description').value = role.description || '';
            document.getElementById('edit-role-status').value = role.status || 'active';
            document.getElementById('edit-role-branch').value = role.branch_id || '';
            window.openModal('edit-role-modal');
        }

        function confirmDeleteRole(roleId, roleName, usersCount) {
            const form = document.getElementById('delete-role-form');
            if (!form) return;
            form.action = '{{ url('/admin/roles') }}/' + roleId;
            document.getElementById('delete-role-name').innerText = roleName;
            const warningEl = document.getElementById('delete-role-affected-warning');
            const submitBtn = document.getElementById('delete-role-submit-btn');

            if (usersCount > 0) {
                warningEl.innerHTML = '<strong>Action Blocked:</strong> This role currently has <strong>' + usersCount + ' active assigned user(s)</strong>. Please reassign those users to another role under Administration → Users before deleting.';
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                warningEl.innerText = 'This custom role has 0 assigned users and is eligible for immediate permanent removal.';
                submitBtn.disabled = false;
                submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }

            window.openModal('delete-role-modal');
        }
    </script>
</x-layouts.app>
