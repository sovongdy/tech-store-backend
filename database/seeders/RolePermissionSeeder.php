<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Dashboard
            'view_dashboard',
            // Orders
            'view_orders',
            'update_orders',
            'delete_orders',
            // Products
            'view_products',
            'create_products',
            'edit_products',
            'delete_products',
            // Categories & Brands
            'manage_categories',
            'manage_brands',
            // User & Role Management
            'view_users',
            'create_users',
            'edit_users',
            'delete_users',
            'manage_roles',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name'       => $permission,
                'guard_name' => 'web',
            ]);
        }

        // 1. Admin — full access
        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions($permissions);

        // 2. Seller — catalog & order fulfillment only
        $sellerRole = Role::firstOrCreate(['name' => 'Seller', 'guard_name' => 'web']);
        $sellerRole->syncPermissions([
            'view_dashboard',
            'view_orders',
            'update_orders',
            'view_products',
            'create_products',
            'edit_products',
            'manage_categories',
            'manage_brands',
        ]);

        // 3. Customer — mobile app / storefront user
        Role::firstOrCreate(['name' => 'Customer', 'guard_name' => 'web']);

        // Sync existing users based on their current `role` column
        User::all()->each(function (User $user): void {
            $mappedRole = match (strtolower((string) $user->role)) {
                'admin'  => 'Admin',
                'seller' => 'Seller',
                default  => 'Customer',
            };

            if (! $user->hasRole($mappedRole)) {
                $user->syncRoles([$mappedRole]);
            }
        });
    }
}