<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        $cameras = Product::with('category')
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->where('slug', '!=', 'accessories'))
            ->orderBy('sort_order')
            ->get();

        return view('home', [
            'settings' => CompanySetting::current(),
            'cameras' => $cameras->groupBy(fn ($product) => $product->category->name),
        ]);
    }
}
