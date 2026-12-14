<?php

namespace App\Http\Controllers\Admin\Erp;

use App\Models\Distributor;
use App\Models\Product;
use App\Models\State;
use App\Models\StockLevel;
use App\Models\StockLocation;
use App\Models\StockMovement;
use App\Services\Erp\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** FR-2P-5.1: stock by location, stock-in / transfer / adjustment and the movement log. */
class InventoryController extends ErpController
{
    public function index(Request $request): View
    {
        StockLocation::central(); // make sure the Central Warehouse exists

        $locations = StockLocation::visibleTo($request->user())->orderByRaw("CASE WHEN type = 'warehouse' THEN 0 ELSE 1 END")->orderBy('name')->get();
        $levels = StockLevel::whereIn('stock_location_id', $locations->pluck('id'))->get()->groupBy('product_id');
        $products = Product::whereIn('id', $levels->keys())->orWhere(fn ($q) => $q->where('is_active', true)->where('crm_type', '!=', 'service'))
            ->orderBy('name')->get();

        return view('admin.erp.inventory.index', [
            'locations' => $locations,
            'products' => $products,
            'levels' => $levels->map(fn ($rows) => $rows->pluck('quantity', 'stock_location_id')),
            'distributors' => Distributor::orderBy('company_name')->get(['id', 'company_name']),
            'states' => State::options(),
        ]);
    }

    public function movements(Request $request): View
    {
        $locationIds = StockLocation::visibleTo($request->user())->pluck('id');

        return view('admin.erp.inventory.movements', [
            'movements' => StockMovement::with('product', 'from', 'to', 'creator', 'dispatch')
                ->where(fn ($q) => $q->whereIn('from_location_id', $locationIds)->orWhereIn('to_location_id', $locationIds))
                ->when($request->integer('product'), fn ($q, $id) => $q->where('product_id', $id))
                ->when($request->string('type')->toString(), fn ($q, $t) => $q->where('type', $t))
                ->latest('id')->paginate(40)->withQueryString(),
            'products' => Product::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(Request $request, string $mode): View
    {
        abort_unless(in_array($mode, ['in', 'transfer', 'adjust'], true), 404);
        $this->gate($mode);

        return view('admin.erp.inventory.form', [
            'mode' => $mode,
            'products' => Product::where('crm_type', '!=', 'service')->orderBy('name')->get(['id', 'name', 'sku', 'requires_serial']),
            'locations' => StockLocation::visibleTo($request->user())->where('is_active', true)->orderBy('type')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, string $mode, StockService $stock): RedirectResponse
    {
        abort_unless(in_array($mode, ['in', 'transfer', 'adjust'], true), 404);
        $this->gate($mode);

        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'location_id' => ['required', 'integer', 'exists:stock_locations,id'],
            'to_location_id' => [$mode === 'transfer' ? 'required' : 'nullable', 'integer', 'exists:stock_locations,id'],
            'quantity' => ['required', 'integer', $mode === 'adjust' ? 'between:-100000,100000' : 'between:1,100000'],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => [$mode === 'adjust' ? 'required' : 'nullable', 'string', 'max:500'],
            'serials_text' => ['nullable', 'string', 'max:200000'],
            'serials_file' => ['nullable', 'file', 'max:2048', 'mimes:csv,txt'],
        ], ['notes.required' => 'Give the reason for this adjustment.']);

        $visible = StockLocation::visibleTo($request->user());
        $product = Product::findOrFail($data['product_id']);
        $location = (clone $visible)->findOrFail($data['location_id']);
        $serials = StockService::parseSerials(trim(($data['serials_text'] ?? '')."\n".($request->hasFile('serials_file') ? $request->file('serials_file')->get() : '')));
        $user = $request->user();

        $movement = match ($mode) {
            'in' => $stock->stockIn($product, $location, (int) $data['quantity'], $serials, $data['reference'] ?? null, $data['notes'] ?? null, $user),
            'transfer' => $stock->transfer($product, $location, StockLocation::findOrFail($data['to_location_id']), (int) $data['quantity'], $serials, $data['reference'] ?? null, $user),
            'adjust' => $stock->adjust($product, $location, (int) $data['quantity'], $serials, $data['notes'], $user),
        };

        return redirect()->route('admin.erp.inventory.index')->with('status', $movement->typeLabel().' recorded: '.abs($movement->quantity).' × '.$product->name.'.');
    }

    public function storeLocation(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('inventory.manage'), 403);
        $data = $this->locationData($request);
        StockLocation::create($data);

        return back()->with('status', 'Stock location added.');
    }

    public function updateLocation(Request $request, StockLocation $location): RedirectResponse
    {
        abort_unless($request->user()->can('inventory.manage'), 403);
        $location->update($this->locationData($request, $location));

        return back()->with('status', 'Stock location updated.');
    }

    private function locationData(Request $request, ?StockLocation $location = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9\-]+$/', Rule::unique('stock_locations', 'code')->ignore($location?->id)],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(['warehouse', 'distributor'])],
            'distributor_id' => ['nullable', 'required_if:type,distributor', 'integer', 'exists:distributors,id'],
            'state_id' => ['nullable', 'integer', 'exists:states,id'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ], ['code.regex' => 'Use capital letters, digits and hyphens for the code.']);

        return ['is_active' => $request->boolean('is_active', true), 'distributor_id' => $data['type'] === 'distributor' ? $data['distributor_id'] : null] + $data;
    }

    private function gate(string $mode): void
    {
        abort_unless(request()->user()->can($mode === 'adjust' ? 'inventory.adjust' : 'inventory.manage'), 403);
    }
}
