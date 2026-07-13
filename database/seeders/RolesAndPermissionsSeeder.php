<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Define permissions
        $permissions = [
            'view_dashboard',
            'view_employees', 'manage_employees',
            'view_shifts', 'manage_shifts',
            'view_timekeeping', 'manage_timekeeping',
            'view_payroll', 'manage_payroll',
            'view_reports',
            'view_permissions', 'manage_permissions',
            'view_logs',
            'manage_settings',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        // Admin: All permissions
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $admin->syncPermissions(Permission::all());

        // Manager: Manage everything except system level stuff
        $manager = Role::firstOrCreate(['name' => 'manager']);
        $manager->syncPermissions([
            'view_dashboard',
            'view_employees', 'manage_employees',
            'view_shifts', 'manage_shifts',
            'view_timekeeping', 'manage_timekeeping',
            'view_payroll', 'manage_payroll',
            'view_reports',
        ]);

        // Staff: View only stuff
        $staff = Role::firstOrCreate(['name' => 'staff']);
        $staff->syncPermissions([
            'view_dashboard',
            'view_employees',
            'view_shifts',
            'view_timekeeping',
            'view_payroll',
        ]);
    }
}
