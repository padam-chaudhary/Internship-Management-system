<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create Permissions
        $permissions = [
            'manage-users',
            'manage-internships',
            'submit-reports',
            'review-reports',
            'upload-documents',
            'view-feedback',
            'give-feedback',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Create Roles and Assign Permissions
        $studentRole = Role::firstOrCreate(['name' => 'student']);
        $studentRole->syncPermissions([
            'submit-reports',
            'upload-documents',
            'view-feedback',
        ]);

        $supervisorRole = Role::firstOrCreate(['name' => 'supervisor']);
        $supervisorRole->syncPermissions([
            'review-reports',
            'give-feedback',
            'view-feedback',
        ]);

        $facultySupervisorRole = Role::firstOrCreate(['name' => 'faculty_supervisor']);
        $facultySupervisorRole->syncPermissions([
            'review-reports',
            'give-feedback',
            'view-feedback',
            'manage-internships',
        ]);

        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $adminRole->givePermissionTo(Permission::all());
    }
}