<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Region;
use App\Models\User;
use App\Support\AdminInbox;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $sources = AdminInbox::sources();

        return view('admin.dashboard', [
            'catalogue' => [
                'products' => Product::count(),
                'activeProducts' => Product::where('is_active', true)->count(),
                'featuredProducts' => Product::where('is_featured', true)->count(),
                'categories' => Category::count(),
                'regions' => Region::where('is_active', true)->count(),
                'admins' => User::count(),
            ],
            'inboxTotals' => collect($sources)->map(fn ($source) => $source['model']::count())->all(),
            'thisMonth' => collect($sources)->sum(fn ($source) => $source['model']::where('created_at', '>=', now()->startOfMonth())->count()),
            'activity' => AdminInbox::activity(14),
            'recent' => AdminInbox::recent(10),
            'productsMissingImage' => Product::whereNull('image')->count(),
        ]);
    }
}
