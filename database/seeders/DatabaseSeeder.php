<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Admin, Seller, and Customer test accounts
        $admin = User::create([
            'name'     => 'System Admin',
            'email'    => 'admin@techstore.com',
            'phone'    => '012000001',
            'role'     => 'admin',
            'password' => 'password123',
        ]);

        $seller = User::create([
            'name'     => 'Official Tech Seller',
            'email'    => 'seller@techstore.com',
            'phone'    => '012000002',
            'role'     => 'seller',
            'password' => 'password123',
        ]);

        User::create([
            'name'     => 'Test Customer',
            'email'    => 'customer@techstore.com',
            'phone'    => '012000003',
            'role'     => 'customer',
            'password' => 'password123',
        ]);

        // 2. Create Brands & Categories
        $apple = Brand::create(['name' => 'Apple', 'slug' => 'apple']);
        $samsung = Brand::create(['name' => 'Samsung', 'slug' => 'samsung']);

        $smartphones = Category::create(['name' => 'Smartphones', 'slug' => 'smartphones']);
        $laptops = Category::create(['name' => 'Laptops', 'slug' => 'laptops']);

        // 3. Create a Sample Product with Variants & Specifications
        $iphone = Product::create([
            'seller_id'       => $seller->id,
            'brand_id'        => $apple->id,
            'category_id'     => $smartphones->id,
            'name'            => 'iPhone 16 Pro Max',
            'slug'            => 'iphone-16-pro-max',
            'description'     => 'Flagship smartphone with A18 Pro chip and 5x Telephoto camera.',
            'base_price'      => 1199.00,
            'warranty_months' => 12,
            'is_featured'     => true,
        ]);

        $iphone->variants()->createMany([
            [
                'sku'            => 'IP16PM-256-NAT',
                'price'          => 1199.00,
                'stock_quantity' => 15,
                'attributes'     => ['color' => 'Natural Titanium', 'storage' => '256GB'],
            ],
            [
                'sku'            => 'IP16PM-512-BLK',
                'price'          => 1399.00,
                'stock_quantity' => 8,
                'attributes'     => ['color' => 'Black Titanium', 'storage' => '512GB'],
            ],
        ]);

        $iphone->specifications()->createMany([
            ['spec_group' => 'Display', 'spec_name' => 'Screen Size', 'spec_value' => '6.9-inch Super Retina XDR'],
            ['spec_group' => 'Performance', 'spec_name' => 'Chipset', 'spec_value' => 'Apple A18 Pro'],
        ]);
    }
}
