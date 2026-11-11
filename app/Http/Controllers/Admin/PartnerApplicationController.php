<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PartnerApplication;
use App\Models\Region;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $applications = PartnerApplication::query()
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->where('company_name', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")
                ->orWhere('business_email', 'like', "%{$search}%")))
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.partner-applications.index', [
            'applications' => $applications,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.partner-applications.form', [
            'application' => new PartnerApplication,
            'regions' => Region::orderBy('sort_order')->pluck('name', 'name'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        PartnerApplication::create($this->validated($request));

        return redirect()->route('admin.partner-applications.index')->with('status', 'Partner application created.');
    }

    public function edit(PartnerApplication $partnerApplication): View
    {
        return view('admin.partner-applications.form', [
            'application' => $partnerApplication,
            'regions' => Region::orderBy('sort_order')->pluck('name', 'name'),
        ]);
    }

    public function update(Request $request, PartnerApplication $partnerApplication): RedirectResponse
    {
        $partnerApplication->update($this->validated($request));

        return redirect()->route('admin.partner-applications.index')->with('status', 'Partner application updated.');
    }

    public function destroy(PartnerApplication $partnerApplication): RedirectResponse
    {
        $partnerApplication->delete();

        return redirect()->route('admin.partner-applications.index')->with('status', 'Partner application deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'business_email' => ['required', 'email', 'max:255'],
            'company_name' => ['required', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'region' => ['required', 'string', 'exists:regions,name'],
            'partner_type' => ['required', 'string', 'in:Distributor,Reseller,System Integrator,Other'],
            'message' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', 'string', 'in:new,contacted,closed'],
        ]);
    }
}
