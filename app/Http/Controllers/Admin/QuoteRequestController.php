<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\QuoteRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuoteRequestController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $quoteRequests = QuoteRequest::query()
            ->with('product')
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->where('company_name', 'like', "%{$search}%")
                ->orWhere('first_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%")
                ->orWhere('business_email', 'like', "%{$search}%")))
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.quote-requests.index', [
            'quoteRequests' => $quoteRequests,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.quote-requests.form', [
            'quoteRequest' => new QuoteRequest,
            'products' => Product::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        QuoteRequest::create($this->validated($request));

        return redirect()->route('admin.quote-requests.index')->with('status', 'Quote request created.');
    }

    public function edit(QuoteRequest $quoteRequest): View
    {
        return view('admin.quote-requests.form', [
            'quoteRequest' => $quoteRequest,
            'products' => Product::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function update(Request $request, QuoteRequest $quoteRequest): RedirectResponse
    {
        $quoteRequest->update($this->validated($request));

        return redirect()->route('admin.quote-requests.index')->with('status', 'Quote request updated.');
    }

    public function destroy(QuoteRequest $quoteRequest): RedirectResponse
    {
        $quoteRequest->delete();

        return redirect()->route('admin.quote-requests.index')->with('status', 'Quote request deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'business_email' => ['required', 'email', 'max:255'],
            'company_name' => ['required', 'string', 'max:255'],
            'product_id' => ['nullable', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'country' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:50'],
            'requirements' => ['required', 'string', 'max:5000'],
            'status' => ['required', 'string', 'in:new,contacted,closed'],
        ]);
    }
}
