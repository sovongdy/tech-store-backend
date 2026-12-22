<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ProductResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $query = Product::with(['brand', 'category', 'variants'])
            ->where('is_active', true);

        // Search by product name or description
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filter by category slug
        if ($request->filled('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $request->category));
        }

        // Filter by brand slug
        if ($request->filled('brand')) {
            $query->whereHas('brand', fn ($q) => $q->where('slug', $request->brand));
        }

        // Filter by price range
        if ($request->filled('min_price')) {
            $query->where('base_price', '>=', $request->min_price);
        }
        if ($request->filled('max_price')) {
            $query->where('base_price', '<=', $request->max_price);
        }

        // Filter featured products
        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        // Sorting (price_asc, price_desc, latest)
        match ($request->get('sort')) {
            'price_asc'  => $query->orderBy('base_price', 'asc'),
            'price_desc' => $query->orderBy('base_price', 'desc'),
            default      => $query->latest(),
        };

        $products = $query->paginate($request->get('per_page', 10));

        return $this->success([
            'items' => ProductResource::collection($products),
            'meta'  => [
                'current_page' => $products->currentPage(),
                'last_page'    => $products->lastPage(),
                'per_page'     => $products->perPage(),
                'total'        => $products->total(),
            ],
        ], 'Products retrieved successfully');
    }

    public function show(string $slug)
    {
        $product = Product::with(['brand', 'category', 'variants', 'specifications'])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();

        if (! $product) {
            return $this->error('Product not found', 404);
        }

        return $this->success(new ProductResource($product), 'Product details retrieved');
    }

    public function catalogMeta()
    {
        return $this->success([
            'brands'     => Brand::where('is_active', true)->select('id', 'name', 'slug', 'logo')->get(),
            'categories' => Category::where('is_active', true)->select('id', 'parent_id', 'name', 'slug', 'icon')->get(),
        ], 'Catalog filters retrieved');
    }
}
