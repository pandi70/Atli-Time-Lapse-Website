<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\PurchaseOrder;
use App\Services\Crm\PurchaseOrderService;
use App\Support\Crm\India;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PurchaseOrderController extends Controller
{
    use AuthorizesCrmRecords;

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        return view('admin.crm.purchase-orders.index', [
            'orders' => PurchaseOrder::visibleTo($request->user())
                ->with('lead', 'quote', 'account')
                ->when($search, fn ($q) => $q->where(fn ($q) => $q->where('po_number', 'like', "%{$search}%")
                    ->orWhereHas('lead', fn ($q) => $q->where('reference', 'like', "%{$search}%")->orWhere('company_name', 'like', "%{$search}%"))))
                ->latest('po_date')->latest('id')
                ->paginate(20)->withQueryString(),
            'search' => $search,
        ]);
    }

    /** Manual PO entry from the Purchase Orders list: choose the lead (open, with a sent quote) first. */
    public function pick(Request $request): View
    {
        $search = trim(mb_substr($request->string('q')->toString(), 0, 80));
        $like = '%'.addcslashes($search, '%_\\').'%';

        return view('admin.crm.purchase-orders.pick', [
            'leads' => Lead::visibleTo($request->user())
                ->open()
                ->whereHas('quotes', fn ($q) => $q->whereIn('status', ['sent', 'superseded']))
                ->with(['account', 'quotes' => fn ($q) => $q->whereIn('status', ['sent', 'superseded'])->orderByDesc('is_active')->latest('id')])
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('reference', 'like', $like)
                    ->orWhere('company_name', 'like', $like)->orWhere('contact_name', 'like', $like)
                    ->orWhereHas('account', fn ($q) => $q->where('name', 'like', $like))))
                ->latest('updated_at')->latest('id')
                ->paginate(15)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function create(Lead $lead): View|RedirectResponse
    {
        $this->authorizeRecord($lead);
        $quotes = $lead->quotes()->whereIn('status', ['sent', 'superseded'])->get();
        if ($quotes->isEmpty()) {
            return redirect()->route('admin.crm.leads.show', $lead)->with('error', 'Send a quote before recording a PO.');
        }

        return view('admin.crm.purchase-orders.create', ['lead' => $lead->load('account'), 'quotes' => $quotes,
            'back' => request('from') === 'list' ? route('admin.crm.purchase-orders.pick') : route('admin.crm.leads.show', $lead)]);
    }

    public function store(Request $request, Lead $lead, PurchaseOrderService $service): RedirectResponse
    {
        $this->authorizeRecord($lead);
        $today = Carbon::today(config('crm.display_timezone'))->toDateString();

        $data = $request->validate([
            'quote_id' => ['required', 'integer'],
            'po_number' => ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9\-\/#._ ]+$/'],
            'po_date' => ['required', 'date', 'before_or_equal:'.$today],
            'po_value' => ['required', 'numeric', 'gt:0', 'max:9999999999', 'decimal:0,2'],
            'po_file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png'],
            'billing_gstin' => ['nullable', 'string', 'max:20'],
            'shipping_address' => ['required', 'string', 'max:1000'],
            'variance_note' => ['nullable', 'string', 'max:1000'],
        ], [
            'po_date.before_or_equal' => 'The PO date cannot be in the future.',
            'po_value.gt' => 'The PO value must be more than zero.',
            'po_file.mimes' => 'Upload the PO as a PDF, JPG or PNG file.',
            'po_file.mimetypes' => 'The uploaded file is not a real PDF, JPG or PNG.',
            'po_file.max' => 'The PO file can be at most 10 MB.',
        ]);

        if (filled($data['billing_gstin'] ?? null) && ! India::isValidGstin(India::normalizeGstin($data['billing_gstin']))) {
            return back()->withInput()->withErrors(['billing_gstin' => 'Enter a valid 15-character GSTIN.']);
        }

        $po = $service->record($lead, $data, $request->file('po_file'), $request->user());

        return redirect()->route('admin.crm.leads.show', $lead)->with('status', 'PO '.$po->po_number.' recorded. Lead marked Order Won.');
    }

    public function file(PurchaseOrder $purchaseOrder): Response
    {
        $this->authorizeRecord($purchaseOrder->lead);
        $disk = Storage::disk(config('crm.disk'));
        abort_unless($disk->exists($purchaseOrder->file_path), 404);

        return $disk->response($purchaseOrder->file_path, $purchaseOrder->file_name);
    }
}
