<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Product;

class ProductController extends Controller
{
    public function index()
    {
        return view('products.index', [
            'settings' => CompanySetting::current(),
            'categories' => Category::orderBy('sort_order')
                ->with(['products' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')])
                ->get(),
        ]);
    }

    public function show(Product $product)
    {
        abort_unless($product->is_active, 404);

        $product->load('category', 'documents');

        return view('products.show', [
            'settings' => CompanySetting::current(),
            'product' => $product,
            'related' => Product::where('category_id', $product->category_id)
                ->where('id', '!=', $product->id)
                ->where('is_active', true)
                ->limit(4)
                ->get(),
        ]);
    }
}
