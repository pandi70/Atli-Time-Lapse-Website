<?php

namespace App\Http\Controllers\Admin;

use App\Support\FormRules;
use App\Http\Controllers\Controller;
use App\Models\Region;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegionController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $regions = Region::query()
            ->when($search, fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('sort_order')
            ->paginate(10)
            ->withQueryString();

        return view('admin.regions.index', [
            'regions' => $regions,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.regions.form', ['region' => new Region]);
    }

    public function store(Request $request): RedirectResponse
    {
        Region::create($this->validated($request));

        return redirect()->route('admin.regions.index')->with('status', 'Region created.');
    }

    public function edit(Region $region): View
    {
        return view('admin.regions.form', ['region' => $region]);
    }

    public function update(Request $request, Region $region): RedirectResponse
    {
        $region->update($this->validated($request, $region));

        return redirect()->route('admin.regions.index')->with('status', 'Region updated.');
    }

    public function destroy(Region $region): RedirectResponse
    {
        $region->delete();

        return redirect()->route('admin.regions.index')->with('status', 'Region deleted.');
    }

    private function validated(Request $request, ?Region $region = null): array
    {
        $data = $request->validate([
            'name' => [...FormRules::place(), Rule::unique('regions', 'name')->ignore($region?->id)],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ], ['name.regex' => 'The region name may only contain letters, spaces, dots and hyphens.']);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
