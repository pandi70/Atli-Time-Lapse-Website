<?php

namespace App\Http\Controllers\Admin\Erp;

use App\Models\Dispatch;
use App\Models\SalesOrder;
use App\Models\SerialNumber;
use App\Models\StockLevel;
use App\Models\StockLocation;
use App\Services\Erp\DispatchService;
use App\Services\Erp\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class DispatchController extends ErpController
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        return view('admin.erp.dispatches.index', [
            'dispatches' => Dispatch::visibleTo($request->user())
                ->with('salesOrder', 'location')->withSum('items', 'quantity')
                ->when($search, fn ($q) => $q->where(fn ($q) => $q->where('challan_number', 'like', "%{$search}%")
                    ->orWhere('awb_number', 'like', "%{$search}%")
                    ->orWhereHas('salesOrder', fn ($q) => $q->where('so_number', 'like', "%{$search}%")->orWhere('buyer_name', 'like', "%{$search}%"))))
                ->latest('dispatch_date')->latest('id')->paginate(20)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function create(Request $request, SalesOrder $salesOrder): View|RedirectResponse
    {
        $this->authorizeRecord($salesOrder);
        $salesOrder->load('items.product');
        if ($salesOrder->items->every(fn ($i) => $i->toDispatch() === 0)) {
            return redirect()->route('admin.erp.sales-orders.show', $salesOrder)->with('error', 'Everything on this order has been dispatched.');
        }

        $locations = StockLocation::visibleTo($request->user())->where('is_active', true)->orderBy('type')->orderBy('name')->get();
        $location = $locations->firstWhere('id', (int) $request->query('location')) ?? $locations->first();
        if (! $location) {
            return redirect()->route('admin.erp.inventory.index')->with('error', 'Create a stock location first.');
        }

        $productIds = $salesOrder->items->pluck('product_id')->filter();

        return view('admin.erp.dispatches.create', [
            'order' => $salesOrder,
            'locations' => $locations,
            'location' => $location,
            'stock' => StockLevel::where('stock_location_id', $location->id)->whereIn('product_id', $productIds)->pluck('quantity', 'product_id'),
            'serials' => SerialNumber::where('stock_location_id', $location->id)->where('status', 'in_stock')
                ->whereIn('product_id', $productIds)->orderBy('serial')->get()->groupBy('product_id'),
        ]);
    }

    public function store(Request $request, SalesOrder $salesOrder, DispatchService $service): RedirectResponse
    {
        $this->authorizeRecord($salesOrder);
        $data = $request->validate([
            'stock_location_id' => ['required', 'integer', 'exists:stock_locations,id'],
            'dispatch_date' => ['required', 'date', 'before_or_equal:today'],
            'courier_name' => ['nullable', 'string', 'max:120'],
            'awb_number' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'qty' => ['required', 'array'],
            'qty.*' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'serials' => ['nullable', 'array'],
            'serials.*' => ['nullable', 'array'],
            'serials.*.*' => ['string', 'max:80'],
            'serials_text' => ['nullable', 'array'],
            'serials_text.*' => ['nullable', 'string', 'max:20000'],
        ], ['dispatch_date.before_or_equal' => 'The dispatch date cannot be in the future.']);

        $location = StockLocation::visibleTo($request->user())->findOrFail($data['stock_location_id']);

        // Serials can be ticked from the in-stock list or pasted / scanned into the box.
        $serials = [];
        foreach ($data['qty'] as $itemId => $qty) {
            $serials[$itemId] = array_merge($data['serials'][$itemId] ?? [], StockService::parseSerials($data['serials_text'][$itemId] ?? null));
        }

        $dispatch = $service->create($salesOrder, $location, $data['qty'], $serials, $data, $request->user());

        return redirect()->route('admin.erp.sales-orders.show', $salesOrder)
            ->with('status', 'Dispatched on challan '.$dispatch->challan_number.'. Create the tax invoice for it next.');
    }

    public function pdf(Dispatch $dispatch): Response
    {
        $this->authorizeRecord($dispatch);

        return $this->pdfResponse($dispatch->snapshot, $dispatch->fileName());
    }
}
