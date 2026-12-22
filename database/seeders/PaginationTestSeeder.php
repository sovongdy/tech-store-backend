<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PaginationTestSeeder extends Seeder
{
    public function run(): void
    {
        $brandHasSlug = Schema::hasColumn('brands', 'slug');
        $brandHasActive = Schema::hasColumn('brands', 'is_active');

        $categoryHasSlug = Schema::hasColumn('categories', 'slug');
        $categoryHasActive = Schema::hasColumn('categories', 'is_active');

        $brandIds = [];
        $categoryIds = [];

        // 1. Create 50 Brands
        for ($i = 1; $i <= 200; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $name = "Tech Brand {$num}";
            $data = ['name' => $name];

            if ($brandHasSlug) {
                $data['slug'] = Str::slug($name);
            }
            if ($brandHasActive) {
                $data['is_active'] = true;
            }

            $brand = Brand::firstOrCreate(['name' => $name], $data);
            $brandIds[] = $brand->id;
        }

        // 2. Create 50 Categories
        for ($i = 1; $i <= 200; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $name = "Electronics Category {$num}";
            $data = ['name' => $name];

            if ($categoryHasSlug) {
                $data['slug'] = Str::slug($name);
            }
            if ($categoryHasActive) {
                $data['is_active'] = true;
            }

            $category = Category::firstOrCreate(['name' => $name], $data);
            $categoryIds[] = $category->id;
        }

        // 3. Create 50 Products with Variants
        $deviceTypes = ['Smartphone', 'Laptop', 'Tablet', 'Smartwatch', 'Headphones', 'Monitor', 'Keyboard', 'Router'];
        $colors = ['Space Black', 'Silver', 'Titanium Gray', 'Midnight Blue'];
        $storages = ['128GB', '256GB', '512GB', '1TB'];

        for ($i = 1; $i <= 200; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $type = $deviceTypes[($i - 1) % count($deviceTypes)];
            $name = "{$type} Pro Max Edition {$num}";
            $slug = Str::slug($name);
            $basePrice = rand(99, 1899) + 0.99;

            $product = Product::firstOrCreate(
                ['slug' => $slug],
                [
                    'name'            => $name,
                    'brand_id'        => $brandIds[array_rand($brandIds)],
                    'category_id'     => $categoryIds[array_rand($categoryIds)],
                    'base_price'      => $basePrice,
                    'warranty_months' => [12, 24][array_rand([12, 24])],
                    'is_featured'     => $i <= 5,
                    'is_active'       => true,
                    'description'     => "<p>High-performance {$type} engineered for speed, reliability, and everyday productivity.</p>",
                ]
            );

            // Create 1-2 variants per product so Stock badges (In Stock / Low Stock / Out of Stock) populate
            if ($product->variants()->count() === 0) {
                ProductVariant::create([
                    'product_id'     => $product->id,
                    'sku'            => "SKU-{$num}-A",
                    'price'          => $basePrice,
                    'stock_quantity' => [0, 3, 15, 25, 40][array_rand([0, 3, 15, 25, 40])],
                    'is_active'      => true,
                    'attributes'     => [
                        'color'   => $colors[array_rand($colors)],
                        'storage' => $storages[array_rand($storages)],
                    ],
                ]);
            }
        }
    }
}