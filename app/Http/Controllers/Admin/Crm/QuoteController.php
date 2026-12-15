<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CompanySetting;
use App\Models\CrmSetting;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Quote;
use App\Models\State;
use App\Services\Crm\QuoteAttachments;
use App\Services\Crm\QuoteService;
use App\Support\Crm\Geo;
use App\Support\Crm\India;
use App\Support\Crm\Rbac;
use App\Support\Crm\Terms;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class QuoteController extends Controller
{
    use AuthorizesCrmRecords;

    public const GST_RATES = [0, 5, 12, 18, 28];

    public function __construct(private QuoteService $quotes) {}

    /** "Respond / Create Quote": open (or create) the draft for this lead. */
    public function store(Lead $lead): RedirectResponse
    {
        $this->authorizeRecord($lead);
        $quote = $this->quotes->draftFor($lead);

        return redirect()->route('admin.crm.quotes.edit', $quote);
    }

    public function show(Quote $quote, QuoteAttachments $attachments): View|RedirectResponse
    {
        $this->authorizeRecord($quote->lead);

        return view('admin.crm.quotes.show', [
            'quote' => $quote->load('lead', 'items', 'billingState', 'shippingState', 'sellerState', 'sender'),
            'versions' => $quote->lead->quotes()->get(),
            'attachments' => $attachments->resolve($quote),
        ]);
    }

    public function edit(Quote $quote, QuoteAttachments $attachments): View|RedirectResponse
    {
        $this->authorizeRecord($quote->lead);
        if (! $quote->isDraft() || $quote->isPendingApproval()) {
            return redirect()->route('admin.crm.quotes.show', $quote);
        }

        $products = Product::where('is_active', true)->orderBy('sort_order')->get();

        return view('admin.crm.quotes.edit', [
            'quote' => $quote->load('lead.account', 'items', 'sellerState'),
            'states' => State::options(),
            'products' => $products,
            'productData' => $products->mapWithKeys(fn (Product $p) => [$p->id => $this->quotes->lineFromProduct($p)])->all(),
            'gstRates' => self::GST_RATES,
            'settings' => CrmSetting::current(),
            'attachments' => $attachments->resolve($quote),
        ]);
    }

    public function update(Request $request, Quote $quote): RedirectResponse
    {
        $this->authorizeRecord($quote->lead);

        $data = $request->validate([
            'lock_version' => ['required', 'integer'],
            'issue_date' => ['required', 'date'],
            'valid_until' => ['required', 'date', 'after_or_equal:issue_date'],
            'buyer_name' => ['required', 'string', 'min:2', 'max:150'],
            'buyer_gstin' => ['nullable', 'string', 'max:20'],
            'billing_address' => ['required', 'string', 'max:1000'],
            'billing_state_id' => ['required', 'integer', 'exists:states,id'],
            'shipping_address' => ['nullable', 'string', 'max:1000'],
            'shipping_state_id' => ['nullable', 'integer', 'exists:states,id'],
            'terms' => ['required', 'string', 'max:20000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'discount_type' => ['nullable', Rule::in(['amount', 'percent'])],
            'discount_value' => ['nullable', 'numeric', 'min:0', 'max:99999999', 'decimal:0,2'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.sku_code' => ['nullable', 'string', 'max:40'],
            'items.*.name' => ['required', 'string', 'max:150'],
            'items.*.description' => ['nullable', 'string', 'max:500'],
            'items.*.hsn_sac' => ['nullable', 'string', 'max:10', 'regex:/^[0-9]{4,8}$/'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:99999999', 'decimal:0,2'],
            'items.*.gst_rate' => ['required', Rule::in(self::GST_RATES)],
            'items.*.discount_type' => ['nullable', Rule::in(['amount', 'percent'])],
            'items.*.discount_value' => ['nullable', 'numeric', 'min:0', 'max:99999999', 'decimal:0,2'],
            'excluded_attachments' => ['nullable', 'array'],
            'excluded_attachments.*' => ['string', 'max:40'],
        ], [
            'valid_until.after_or_equal' => 'The validity date must be on or after the issue date.',
            'items.*.hsn_sac.regex' => 'HSN/SAC codes are 4 to 8 digits.',
        ], ['items.*.unit_price' => 'unit price', 'items.*.quantity' => 'quantity', 'items.*.name' => 'item name']);

        if (($data['discount_type'] ?? null) === 'percent' && ($data['discount_value'] ?? 0) > 100) {
            throw ValidationException::withMessages(['discount_value' => 'A percentage discount cannot exceed 100%.']);
        }
        foreach ($data['items'] as $i => $item) {
            if (($item['discount_type'] ?? null) === 'percent' && ($item['discount_value'] ?? 0) > 100) {
                throw ValidationException::withMessages(["items.$i.discount_value" => 'A percentage discount cannot exceed 100%.']);
            }
        }
        if ($error = Geo::gstinMismatch($data['buyer_gstin'] ?? null, State::find($data['billing_state_id']))) {
            throw ValidationException::withMessages(['buyer_gstin' => $error]);
        }

        $quote = $this->quotes->saveDraft($quote, $data);

        if ($request->input('action') === 'send') {
            return redirect()->route('admin.crm.quotes.compose', $quote);
        }

        $flags = array_filter([
            $quote->is_non_standard_terms ? 'non-standard T&Cs' : null,
            $quote->is_below_floor_price ? 'price below floor' : null,
            $quote->has_zero_price ? 'zero price / 100% discount' : null,
        ]);

        return redirect()->route('admin.crm.quotes.edit', $quote)->with('status', 'Draft saved. Grand total '.India::money($quote->grand_total).'.'
            .($flags ? ' Flagged: '.implode(', ', $flags).'.' : ''));
    }

    /** Stored PDF for sent quotes; a live DRAFT preview otherwise. */
    public function pdf(Request $request, Quote $quote): Response
    {
        $this->authorizeRecord($quote->lead);
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        if ($quote->pdf_path && Storage::disk(config('crm.disk'))->exists($quote->pdf_path)) {
            return Storage::disk(config('crm.disk'))->response($quote->pdf_path, $quote->fileName(), [
                'Content-Type' => 'application/pdf',
            ], $disposition);
        }

        $pdf = $this->quotes->renderPdf($quote, store: false);

        return $disposition === 'attachment' ? $pdf->download('DRAFT-'.$quote->fileName()) : $pdf->stream('DRAFT-'.$quote->fileName());
    }

    public function uploadAttachment(Request $request, Quote $quote): RedirectResponse
    {
        $this->authorizeRecord($quote->lead);
        abort_unless($quote->isDraft(), 422, 'Only drafts can be changed.');

        $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png'],
        ], ['file.mimes' => 'Attach a PDF, JPG or PNG file.', 'file.max' => 'Files can be at most 10 MB.']);

        $file = $request->file('file');
        $name = Str::limit(preg_replace('/[^A-Za-z0-9 _.\-]+/', '_', $file->getClientOriginalName()), 150, '');
        $path = $file->storeAs('crm/quotes/'.$quote->lead->reference.'/custom', Str::random(8).'-'.$name, config('crm.disk'));

        $settings = $quote->attachment_settings ?? [];
        $settings['custom'][] = ['name' => $name, 'path' => $path];
        $quote->update(['attachment_settings' => $settings]);

        return back()->with('status', 'Attachment added.');
    }

    public function removeAttachment(Quote $quote, int $index): RedirectResponse
    {
        $this->authorizeRecord($quote->lead);
        abort_unless($quote->isDraft(), 422, 'Only drafts can be changed.');

        $settings = $quote->attachment_settings ?? [];
        if (isset($settings['custom'][$index])) {
            Storage::disk(config('crm.disk'))->delete($settings['custom'][$index]['path']);
            array_splice($settings['custom'], $index, 1);
            $quote->update(['attachment_settings' => $settings]);
        }

        return back()->with('status', 'Attachment removed.');
    }

    /** FR-6.6 email preview before sending. */
    public function compose(Quote $quote, QuoteAttachments $attachments): View|RedirectResponse
    {
        $this->authorizeRecord($quote->lead);
        if (! $quote->isDraft() || $quote->isPendingApproval()) {
            return redirect()->route('admin.crm.quotes.show', $quote);
        }

        $lead = $quote->lead;
        $company = CompanySetting::current();
        $settings = CrmSetting::current();
        $user = auth()->user();
        $resolved = $attachments->resolve($quote);
        $active = array_filter($resolved['pamphlets'], fn ($p) => ! $p['excluded']);
        $bytes = array_sum(array_column($active, 'size')) + array_sum(array_column($resolved['custom'], 'size'));

        return view('admin.crm.quotes.compose', [
            'quote' => $quote->load('items'),
            'lead' => $lead,
            'attachments' => $resolved,
            'oversize' => $bytes > (config('crm.max_attachment_mb', 15) * 1024 * 1024) - 500 * 1024,
            'bcc' => array_filter([$settings->centralBcc(), $lead->distributor?->email]),
            'whatsappAvailable' => app(\App\Services\Crm\WhatsAppService::class)->enabled() && \App\Services\Crm\WhatsAppService::waId($lead->mobile),
            'needsApproval' => $quote->hasDeviation() && ! $user->hasRole(Rbac::CENTRAL_ADMIN) && $quote->approval_status !== 'approved',
            'defaults' => [
                'subject' => 'Quotation '.$quote->label().' — '.($company->company_name ?? 'ATLI India'),
                'message' => "Dear {$lead->contact_name},\n\nThank you for your enquiry {$lead->reference}. Please find attached our quotation {$quote->label()} "
                    .'for '.$quote->items->pluck('name')->implode(', ').', valid until '.$quote->valid_until->format('d M Y').".\n\n"
                    .'Grand total: '.India::money($quote->grand_total)." (including GST).\n\n"
                    ."Product brochures are attached for your reference. Please reply to this email with any questions or changes.\n\n"
                    ."Warm regards,\n".$user->name."\n".($company->company_name ?? '').($company->phone ? "\n".$company->phone : ''),
            ],
            'standardTerms' => $settings->standard_terms,
        ]);
    }

    public function send(Request $request, Quote $quote): RedirectResponse
    {
        $this->authorizeRecord($quote->lead);
        $data = $request->validate([
            'to' => ['required', 'email:rfc,strict', 'max:150'],
            'cc' => ['nullable', 'string', 'max:500', function ($attr, $value, $fail) {
                foreach (array_filter(array_map('trim', explode(',', (string) $value))) as $email) {
                    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $fail("CC contains an invalid address: {$email}");
                    }
                }
            }],
            'subject' => ['required', 'string', 'max:250'],
            'message' => ['required', 'string', 'max:10000'],
            'confirm_deviation' => ['nullable', 'boolean'],
            'deviation_note' => ['nullable', 'string', 'max:500'],
            'whatsapp' => ['nullable', 'boolean'],
        ]);

        $this->quotes->send($quote, $data, $request->user());

        return redirect()->route('admin.crm.leads.show', $quote->lead)->with('status', 'Quote '.$quote->label().' sent to '.$data['to'].'.');
    }

    public function revise(Quote $quote): RedirectResponse
    {
        $this->authorizeRecord($quote->lead);
        if ($quote->lead->isClosed()) {
            return back()->with('error', 'Reopen the lead before revising its quote.');
        }
        $draft = $this->quotes->revise($quote);

        return redirect()->route('admin.crm.quotes.edit', $draft)->with('status', 'Revision '.$draft->label().' created. Edit and send it when ready.');
    }

    public function submitApproval(Request $request, Quote $quote): RedirectResponse
    {
        $this->authorizeRecord($quote->lead);
        $email = $request->validate([
            'to' => ['nullable', 'email:rfc,strict', 'max:150'],
            'cc' => ['nullable', 'string', 'max:500'],
            'subject' => ['nullable', 'string', 'max:250'],
            'message' => ['nullable', 'string', 'max:10000'],
            'whatsapp' => ['nullable', 'boolean'],
        ]);
        $this->quotes->submitForApproval($quote, $request->user(), $email);

        return redirect()->route('admin.crm.leads.show', $quote->lead)
            ->with('status', 'Submitted for Central Admin approval. Your email will go to the customer as soon as it is approved.');
    }

    public function decide(Request $request, Quote $quote): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'approval_remarks' => ['nullable', 'string', 'max:1000'],
        ]);
        $result = $this->quotes->decide($quote, $data['decision'] === 'approve', $data['approval_remarks'] ?? null, $request->user());

        if ($data['decision'] === 'reject') {
            return back()->with('status', 'Quote '.$quote->label().' rejected. The requester was notified.');
        }
        if ($result['sent']) {
            return back()->with('status', 'Quote '.$quote->label().' approved and sent to the customer.');
        }

        return back()->with($result['error'] ? 'error' : 'status', 'Quote '.$quote->label().' approved.'
            .($result['error'] ? ' It could not be sent automatically: '.$result['error'] : ' It can now be sent.'));
    }

    /** FR-2P-2.2: Central Admin approval queue with T&C diff and floor variance. */
    public function approvals(): View
    {
        $pending = Quote::where('approval_status', 'pending_approval')->where('status', 'draft')
            ->with('lead', 'items', 'requester')->oldest('approval_requested_at')->get();
        $recent = Quote::whereIn('approval_status', ['approved', 'rejected'])->whereNotNull('approved_at')
            ->with('lead', 'approver', 'requester')->latest('approved_at')->limit(20)->get();

        return view('admin.crm.quotes.approvals', compact('pending', 'recent'));
    }

    public function destroy(Quote $quote): RedirectResponse
    {
        $this->authorizeRecord($quote->lead);
        if (! $quote->isDraft()) {
            return back()->with('error', 'Sent quotes are permanent records and cannot be deleted.');
        }
        $lead = $quote->lead;
        AuditLog::record('quote.draft_deleted', $quote);
        $quote->delete();

        return redirect()->route('admin.crm.leads.show', $lead)->with('status', 'Draft discarded.');
    }

    /** Side-by-side diff used by the edit & compose screens. */
    public static function termsDiff(Quote $quote): array
    {
        return Terms::diff(CrmSetting::current()->standard_terms, $quote->terms);
    }
}
