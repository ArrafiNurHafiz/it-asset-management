<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'view-dashboard',
            'manage-users',
            'manage-departments',
            'manage-locations',
            'manage-vendors',
            'manage-categories',
            'manage-assets',
            'manage-assignments',
            'manage-licenses',
            'manage-maintenance',
            'manage-requests',
            'approve-requests',
            'view-asset-reports',
            'view-activity-logs',
            'manage-settings',
            'view-own-assets',
            'create-requests',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission);
        }

        $superAdmin = Role::findOrCreate('super-admin');
        $superAdmin->givePermissionTo(Permission::all());

        $admin = Role::findOrCreate('admin');
        $admin->givePermissionTo([
            'view-dashboard',
            'manage-departments',
            'manage-locations',
            'manage-vendors',
            'manage-categories',
            'manage-assets',
            'manage-assignments',
            'manage-licenses',
            'manage-maintenance',
            'manage-requests',
        ]);

        $manager = Role::findOrCreate('manager');
        $manager->givePermissionTo([
            'view-dashboard',
            'approve-requests',
            'view-asset-reports',
        ]);

        $employee = Role::findOrCreate('employee');
        $employee->givePermissionTo([
            'view-own-assets',
            'create-requests',
        ]);
    }
}
