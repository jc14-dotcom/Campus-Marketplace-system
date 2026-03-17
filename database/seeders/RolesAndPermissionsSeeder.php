<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Seed roles and baseline permissions for the marketplace.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'create item',
            'edit own item',
            'delete own item',
            'send message',
            'wishlist item',
            'rate seller',
            'report item',
            'moderate item',
            'ban user',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $admin = Role::firstOrCreate(['name' => 'Admin']);
        $student = Role::firstOrCreate(['name' => 'Student']);
        $moderator = Role::firstOrCreate(['name' => 'Moderator']);

        $admin->syncPermissions(Permission::all());
        $moderator->syncPermissions(['moderate item', 'ban user', 'report item']);
        $student->syncPermissions([
            'create item',
            'edit own item',
            'delete own item',
            'send message',
            'wishlist item',
            'rate seller',
            'report item',
        ]);
    }
}
