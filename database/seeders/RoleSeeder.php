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
        $superAdminRole->givePermissionTo(['manage-users', 'view-logs', 'manage-roles']);

        // Create super admin user (idempotent)
        $superAdmin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Super Admin',
                'password' => bcrypt('password'),
                'employee_id' => 'EMP000',
                'department' => 'IT',
            ]
        );
        if (!$superAdmin->hasRole('super-admin')) {
            $superAdmin->assignRole('super-admin');
        }

        // Create existing users
        $pmoUser = User::firstOrCreate(
            ['email' => 'pmo@example.com'],
            [
                'name' => 'PMO Lead',
                'password' => bcrypt('password'),
                'employee_id' => 'EMP001',
                'department' => 'PMO',
            ]
        );
        if (!$pmoUser->hasRole('pmo')) {
            $pmoUser->assignRole('pmo');
        }

        $approverUser = User::firstOrCreate(
            ['email' => 'approver@example.com'],
            [
                'name' => 'Committee Member',
                'password' => bcrypt('password'),
                'employee_id' => 'EMP002',
                'department' => 'Executive',
            ]
        );
        if (!$approverUser->hasRole('approver')) {
            $approverUser->assignRole('approver');
        }

        $requesterUser = User::firstOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'John Doe',
                'password' => bcrypt('password'),
                'employee_id' => 'EMP003',
                'department' => 'IT',
            ]
        );
        if (!$requesterUser->hasRole('requester')) {
            $requesterUser->assignRole('requester');
        }
    }
}
