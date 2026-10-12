<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissionsByModule = [
            'dashboard' => [
                'dashboard.view' => 'View Dashboard',
            ],
            'appointments' => [
                'appointments.view' => 'View Appointments',
                'appointments.create' => 'Create Appointments',
                'appointments.update' => 'Update Appointments',
                'appointments.cancel' => 'Cancel Appointments',
            ],
            'customers' => [
                'customers.view' => 'View Customers',
                'customers.create' => 'Create Customers',
                'customers.update' => 'Update Customers',
                'customers.delete' => 'Delete Customers',
            ],
            'services' => [
                'services.view' => 'View Services',
                'services.manage' => 'Manage Services & Categories',
            ],
            'staff' => [
                'staff.view' => 'View Staff',
                'staff.manage' => 'Manage Staff & Schedules',
            ],
            'pos' => [
                'pos.access' => 'Access POS Register',
                'pos.checkout' => 'Process Checkout & Sales',
                'pos.refund' => 'Process Refunds',
            ],
            'finance' => [
                'finance.view_reports' => 'View Financial Reports',
                'finance.expenses' => 'Manage Expenses',
                'finance.payroll' => 'Manage Payroll & Commissions',
            ],
            'inventory' => [
                'inventory.view' => 'View Stock Levels',
                'inventory.manage' => 'Manage Products & Purchase Orders',
                'inventory.adjust' => 'Adjust Stock & Movements',
            ],
            'ai' => [
                'ai.configure' => 'Configure AI Agents & Prompts',
                'ai.conversations' => 'View AI Conversations & Audits',
            ],
            'settings' => [
                'settings.manage' => 'Manage Salon Settings & Branches',
                'settings.roles' => 'Manage Roles & Permissions',
            ],
        ];

        $createdPermissions = [];
        foreach ($permissionsByModule as $module => $perms) {
            foreach ($perms as $slug => $label) {
                $createdPermissions[$slug] = Permission::firstOrCreate(
                    ['name' => $slug],
                    [
                        'display_name' => $label,
                        'module' => $module,
                        'description' => "Allows user to {$label}",
                    ]
                );
            }
        }

        // Default system templates for roles (tenant_id = null for base templates)
        $rolesConfig = [
            'Salon Owner' => [
                'is_system' => true,
                'description' => 'Complete administrative access to all salon operations, finance, and settings.',
                'permissions' => array_keys($createdPermissions),
            ],
            'Branch Manager' => [
                'is_system' => true,
                'description' => 'Manage branch operations, appointments, staff schedules, and inventory.',
                'permissions' => [
                    'dashboard.view', 'appointments.view', 'appointments.create', 'appointments.update', 'appointments.cancel',
                    'customers.view', 'customers.create', 'customers.update',
                    'services.view', 'staff.view', 'staff.manage',
                    'pos.access', 'pos.checkout',
                    'inventory.view', 'inventory.manage', 'inventory.adjust',
                ],
            ],
            'Receptionist' => [
                'is_system' => true,
                'description' => 'Handles appointment bookings, check-in, customer profiles, and checkout.',
                'permissions' => [
                    'dashboard.view', 'appointments.view', 'appointments.create', 'appointments.update', 'appointments.cancel',
                    'customers.view', 'customers.create', 'customers.update',
                    'services.view', 'staff.view',
                    'pos.access', 'pos.checkout',
                ],
            ],
            'Cashier' => [
                'is_system' => true,
                'description' => 'POS billing, invoice management, cash register opening/closing.',
                'permissions' => [
                    'dashboard.view', 'pos.access', 'pos.checkout', 'customers.view',
                ],
            ],
            'Stylist' => [
                'is_system' => true,
                'description' => 'View scheduled clients and services, treatment notes.',
                'permissions' => [
                    'appointments.view', 'customers.view', 'services.view',
                ],
            ],
            'Therapist' => [
                'is_system' => true,
                'description' => 'View treatment bookings and customer consultation records.',
                'permissions' => [
                    'appointments.view', 'customers.view', 'services.view',
                ],
            ],
            'Accountant' => [
                'is_system' => true,
                'description' => 'Access financial audits, expenses, sales reconciliation, and payroll.',
                'permissions' => [
                    'dashboard.view', 'finance.view_reports', 'finance.expenses', 'finance.payroll',
                ],
            ],
            'Staff' => [
                'is_system' => true,
                'description' => 'Standard employee with view-only calendar access.',
                'permissions' => [
                    'appointments.view', 'services.view',
                ],
            ],
        ];

        foreach ($rolesConfig as $roleName => $info) {
            $role = Role::firstOrCreate(
                ['tenant_id' => null, 'name' => $roleName],
                [
                    'display_name' => $roleName,
                    'description' => $info['description'],
                    'is_system' => $info['is_system'],
                ]
            );

            $permIds = [];
            foreach ($info['permissions'] as $pSlug) {
                if (isset($createdPermissions[$pSlug])) {
                    $permIds[] = $createdPermissions[$pSlug]->id;
                }
            }
            $role->permissions()->sync($permIds);
        }
    }
}
