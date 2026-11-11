<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\PartnerApplication;
use App\Models\Product;
use App\Models\QuoteRequest;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'totalProducts' => Product::count(),
            'totalCategories' => Category::count(),
            'featuredProducts' => Product::where('is_featured', true)->count(),
            'inactiveProducts' => Product::where('is_active', false)->count(),
            'totalQuoteRequests' => QuoteRequest::count(),
            'totalPartnerApplications' => PartnerApplication::count(),
            'recentQuoteRequests' => QuoteRequest::with('product')->latest()->take(6)->get(),
            'recentPartnerApplications' => PartnerApplication::latest()->take(6)->get(),
        ]);
    }
}
