<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Create roles (idempotent)
        Role::firstOrCreate(['name' => 'requester']);
        Role::firstOrCreate(['name' => 'pmo']);
        Role::firstOrCreate(['name' => 'approver']);
        Role::firstOrCreate(['name' => 'super-admin']);

        // Create permissions (idempotent)
        Permission::firstOrCreate(['name' => 'manage-users']);
        Permission::firstOrCreate(['name' => 'view-logs']);
        Permission::firstOrCreate(['name' => 'manage-roles']);

        // Assign all permissions to super-admin
        $superAdminRole = Role::findByName('super-admin');
        $superAdminRole->syncPermissions(['manage-users', 'view-logs', 'manage-roles']);

        $testUsers = [
            [
                'email' => 'admin@example.com',
                'name' => 'Super User',
                'employee_id' => 'EMP000',
                'department' => 'IT',
                'role' => 'super-admin',
            ],
            [
                'email' => 'pmo@example.com',
                'name' => 'PMO Lead',
                'employee_id' => 'EMP001',
                'department' => 'PMO',
                'role' => 'pmo',
            ],
            [
                'email' => 'approver@example.com',
                'name' => 'Approver User',
                'employee_id' => 'EMP002',
                'department' => 'Executive',
                'role' => 'approver',
            ],
            [
                'email' => 'user@example.com',
                'name' => 'Requester User',
                'employee_id' => 'EMP003',
                'department' => 'IT',
                'role' => 'requester',
            ],
        ];

        foreach ($testUsers as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => 'password',
                    'employee_id' => $data['employee_id'],
                    'department' => $data['department'],
                    'email_verified_at' => now(),
                ]
            );

            if (!$user->hasRole($data['role'])) {
                $user->syncRoles([$data['role']]);
            }
        }
    }
}
