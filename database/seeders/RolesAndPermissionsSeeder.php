<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        Artisan::call('permission:cache-reset');

        $permissions = [
            // platform admin
            'manage users', 'manage roles', 'manage plans', 'manage gateways',
            'manage settings', 'manage blacklist', 'manage languages',
            'view admin reports', 'impersonate users',
            // customer-facing
            'send sms', 'manage contacts', 'manage campaigns', 'manage templates',
            'manage sender ids', 'manage keywords', 'manage api tokens',
            'view reports', 'manage sub accounts', 'buy credits',
        ];

        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $roles = [
            'super-admin' => $permissions, // everything
            'admin' => [
                'manage users', 'manage plans', 'manage gateways', 'manage settings',
                'manage blacklist', 'view admin reports', 'send sms', 'manage contacts',
                'manage campaigns', 'view reports',
            ],
            'manager' => [
                'manage users', 'view admin reports', 'manage campaigns', 'view reports',
            ],
            'sales' => [
                'manage users', 'view admin reports', 'manage plans',
            ],
            'customer' => [
                'send sms', 'manage contacts', 'manage campaigns', 'manage templates',
                'manage sender ids', 'manage keywords', 'manage api tokens',
                'view reports', 'manage sub accounts', 'buy credits',
            ],
            'sub-account' => [
                'send sms', 'manage contacts', 'manage campaigns', 'manage templates',
                'view reports',
            ],
        ];

        foreach ($roles as $roleName => $rolePerms) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($rolePerms);
        }
    }
}
