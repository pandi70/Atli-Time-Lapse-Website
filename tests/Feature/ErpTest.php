<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Distributor;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SerialNumber;
use App\Models\StockLocation;
use App\Models\User;
use App\Services\Crm\PurchaseOrderService;
use App\Services\Crm\QuoteService;
use App\Services\Erp\CreditNoteService;
use App\Services\Erp\DispatchService;
use App\Services\Erp\InvoiceService;
use App\Services\Erp\PaymentService;
use App\Services\Erp\SalesOrderService;
use App\Services\Erp\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ErpTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Product $camera;

    private StockLocation $warehouse;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake(config('crm.disk'));
        config(['crm.api.key' => 'test-key', 'crm.api.secret' => 'test-secret']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('central_admin');
        $this->actingAs($this->admin);

        $category = Category::create(['name' => 'Cameras', 'slug' => 'cameras', 'sort_order' => 1]);
        $this->camera = Product::create([
            'category_id' => $category->id, 'name' => 'ATL4500G', 'slug' => 'atl4500g', 'sku' => 'ATL4500G',
            'price' => 85000, 'sort_order' => 1, 'is_active' => true, 'gst_rate' => 18, 'hsn_sac' => '85258900',
            'requires_serial' => true, 'warranty_months' => 12,
        ]);
        $this->warehouse = StockLocation::central();
    }

    /** Lead → sent quote (2 cameras) → PO → sales order. */
    private function salesOrder(): SalesOrder
    {
        $body = json_encode([
            'lead_source' => 'website_rfq',
            'contact' => ['full_name' => 'Ravi Kumar', 'mobile' => '+91 98765 43210', 'email' => 'ravi@builder.in'],
            'company' => ['name' => 'Ravi Builders'],
            'location' => ['country' => 'IN', 'pincode' => '600083', 'state_code' => '33', 'city' => 'Chennai'],
            'items' => [['sku_code' => 'ATL4500G', 'quantity' => 2]],
        ]);
        $ts = (string) time();
        $ref = $this->call('POST', route('api.v1.leads.ingest'), [], [], [], $this->transformHeadersToServerVars([
            'Content-Type' => 'application/json', 'Accept' => 'application/json', 'X-API-Key' => 'test-key',
            'X-Timestamp' => $ts, 'X-Signature' => hash_hmac('sha256', $ts.'.'.$body, 'test-secret'),
        ]), $body)->assertCreated()->json('lead_ref');
        $lead = Lead::where('reference', $ref)->firstOrFail();

        $quote = app(QuoteService::class)->draftFor($lead);
        $quote->forceFill(['status' => 'sent', 'is_active' => true])->save();

        $po = app(PurchaseOrderService::class)->record($lead, [
            'quote_id' => $quote->id, 'po_number' => 'PO-77', 'po_date' => today()->toDateString(),
            'po_value' => $quote->grand_total, 'shipping_address' => 'Site office, Chennai',
        ], UploadedFile::fake()->create('po.pdf', 20, 'application/pdf'), $this->admin);

        return app(SalesOrderService::class)->fromPurchaseOrder($po, $this->admin);
    }

    private function stockIn(array $serials): void
    {
        app(StockService::class)->stockIn($this->camera, $this->warehouse, count($serials), $serials, 'GRN-1', null, $this->admin);
    }

    private function finalInvoice(SalesOrder $order, int $qty = 2): Invoice
    {
        $item = $order->items->first();
        $invoice = app(InvoiceService::class)->createDraft($order, null, [$item->id => $qty], $this->admin);

        return app(InvoiceService::class)->finalize($invoice, $this->admin)->refresh();
    }

    public function test_a_purchase_order_becomes_a_sales_order_only_once(): void
    {
        $order = $this->salesOrder();

        $this->assertMatchesRegularExpression('/^SO-\d{4}-0001$/', $order->so_number);
        $this->assertSame(1, $order->items()->count());
        $this->assertTrue($order->items->first()->requires_serial);
        $this->assertEquals(2, $order->items->first()->quantity);

        $this->expectException(ValidationException::class);
        app(SalesOrderService::class)->fromPurchaseOrder($order->purchaseOrder, $this->admin);
    }

    public function test_stock_in_rejects_a_serial_count_mismatch_and_duplicates(): void
    {
        $this->assertSame(['SN-1', 'SN-2'], StockService::parseSerials("sn-1, SN-2\nsn-1"));
        $this->assertSame(['SN-1', 'SN-2'], StockService::parseSerials("Serial,Model\nsn-1,ATL4500G\nSN-2,ATL4500G"));

        try {
            app(StockService::class)->stockIn($this->camera, $this->warehouse, 3, ['SN-1', 'SN-2'], null, null, $this->admin);
            $this->fail('A serial count mismatch must be rejected.');
        } catch (ValidationException) {
        }

        $this->stockIn(['SN-1', 'SN-2']);
        $this->assertSame(2, app(StockService::class)->available($this->camera->id, $this->warehouse->id));

        $this->expectException(ValidationException::class);
        $this->stockIn(['SN-2']);
    }

    public function test_partial_dispatch_binds_serials_and_starts_the_warranty(): void
    {
        $order = $this->salesOrder();
        $item = $order->items->first();
        $this->stockIn(['CAM-001', 'CAM-002']);

        // EC-18: ship one of two now.
        $dispatch = app(DispatchService::class)->create($order, $this->warehouse, [$item->id => 1], [$item->id => ['CAM-001']],
            ['dispatch_date' => today()->toDateString(), 'courier_name' => 'Blue Dart', 'awb_number' => 'AWB123'], $this->admin);

        $this->assertSame('partial', $order->refresh()->status);
        $this->assertSame(1, app(StockService::class)->available($this->camera->id, $this->warehouse->id));

        $serial = SerialNumber::where('serial', 'CAM-001')->first();
        $this->assertSame('dispatched', $serial->status);
        $this->assertSame($dispatch->id, $serial->dispatch_id);
        $this->assertTrue($serial->warranty_end->equalTo(today()->addMonths(12)->subDay()));
        $this->assertTrue($serial->warrantyActive());

        // Wrong serial count is refused; the rest of the order then ships.
        try {
            app(DispatchService::class)->create($order, $this->warehouse, [$item->id => 1], [$item->id => []], [], $this->admin);
            $this->fail('A serial-tracked line needs serials.');
        } catch (ValidationException) {
        }
        app(DispatchService::class)->create($order, $this->warehouse, [$item->id => 1], [$item->id => ['CAM-002']], [], $this->admin);
        $this->assertEquals(2, $item->refresh()->dispatched_qty);
        $this->assertSame('partial', $order->refresh()->status, 'Shipped but not yet invoiced.');

        $this->finalInvoice($order);
        $this->assertSame('fulfilled', $order->refresh()->status);

        $this->get(route('admin.erp.dispatches.pdf', $dispatch))->assertOk();
        $this->get(route('admin.erp.serials.show', $serial))->assertOk()->assertSee('CAM-001');
    }

    public function test_invoices_are_numbered_without_gaps_and_locked_once_final(): void
    {
        $order = $this->salesOrder();
        $item = $order->items->first();
        $service = app(InvoiceService::class);

        // A deleted draft must not burn a number.
        $scrap = $service->createDraft($order, null, [$item->id => 1], $this->admin);
        $this->assertNull($scrap->invoice_number);
        $service->deleteDraft($scrap);

        $first = $service->finalize($service->createDraft($order, null, [$item->id => 1], $this->admin), $this->admin)->refresh();
        $fy = \App\Support\Crm\India::fyCode(today());
        $this->assertSame('INV/'.substr($fy, 0, 2).'-'.substr($fy, 2, 2).'/0001', $first->invoice_number);
        $this->assertSame('finalized', $first->status);
        $this->assertNotEmpty($first->snapshot);
        $this->assertEquals(1, $item->refresh()->invoiced_qty);

        // Partial invoicing: the second invoice takes the remaining unit, then nothing is left.
        $second = $service->finalize($service->createDraft($order, null, [$item->id => 1], $this->admin), $this->admin)->refresh();
        $this->assertStringEndsWith('/0002', $second->invoice_number);

        try {
            $service->createDraft($order, null, [$item->id => 1], $this->admin);
            $this->fail('Cannot invoice more than ordered.');
        } catch (ValidationException) {
        }

        // Immutable: a finalised invoice cannot be edited or deleted.
        try {
            $service->updateDraft($first, ['invoice_date' => today()->toDateString(), 'lock_version' => $first->lock_version]);
            $this->fail('A finalised invoice is immutable.');
        } catch (ValidationException) {
        }
        $this->get(route('admin.erp.invoices.edit', $first))->assertRedirect();
        $this->delete(route('admin.erp.invoices.destroy', $first));
        $this->assertDatabaseHas('invoices', ['id' => $first->id, 'status' => 'finalized']);

        $pdf = $this->get(route('admin.erp.invoices.pdf', $first))->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_stale_draft_edits_are_refused(): void
    {
        $order = $this->salesOrder();
        $invoice = app(InvoiceService::class)->createDraft($order, null, [$order->items->first()->id => 1], $this->admin);
        $stale = $invoice->lock_version;

        app(InvoiceService::class)->updateDraft($invoice, ['invoice_date' => today()->toDateString(), 'lock_version' => $stale]);

        $this->expectException(ValidationException::class);
        app(InvoiceService::class)->updateDraft($invoice->refresh(), ['invoice_date' => today()->toDateString(), 'lock_version' => $stale]);
    }

    public function test_payments_tds_and_credit_notes_drive_invoice_status(): void
    {
        $order = $this->salesOrder();
        $invoice = $this->finalInvoice($order);
        $total = (float) $invoice->grand_total;
        $payments = app(PaymentService::class);
        $this->stockIn(['CAM-001', 'CAM-002']);
        $item = $order->items->first();
        app(DispatchService::class)->create($order, $this->warehouse, [$item->id => 2], [$item->id => ['CAM-001', 'CAM-002']], [], $this->admin);

        $this->assertSame('unpaid', $invoice->payment_status);

        $payments->record(['invoice_id' => $invoice->id, 'kind' => 'milestone', 'amount' => 50000, 'payment_date' => today()->toDateString(),
            'mode' => 'NEFT', 'reference' => 'UTR001'], null, $this->admin);
        $this->assertSame('partially_paid', $invoice->refresh()->payment_status);

        try {
            $payments->record(['invoice_id' => $invoice->id, 'kind' => 'final', 'amount' => $total, 'payment_date' => today()->toDateString(), 'mode' => 'NEFT'], null, $this->admin);
            $this->fail('Overpayment must be refused.');
        } catch (ValidationException) {
        }

        // Credit note for one returned camera, restocked.
        $note = app(CreditNoteService::class)->createDraft($invoice, [
            'type' => 'credit', 'mode' => 'items', 'qty' => [$invoice->items->first()->id => 1], 'reason' => 'Damaged in transit', 'restock' => true,
        ], $this->admin);
        app(CreditNoteService::class)->finalize($note, $this->admin, $this->warehouse, [$note->items->first()->id => ['CAM-002']]);
        $this->assertSame('in_stock', SerialNumber::where('serial', 'CAM-002')->value('status'));
        $this->assertStringStartsWith('CN/', $note->refresh()->note_number);
        $this->assertSame(1, app(StockService::class)->available($this->camera->id, $this->warehouse->id));

        $invoice->refresh();
        $balance = (float) $invoice->balance_due;
        $this->assertEqualsWithDelta($total - 50000 - (float) $note->grand_total, $balance, 0.01);

        $tds = round($balance * 0.02, 2);
        $payments->record(['invoice_id' => $invoice->id, 'kind' => 'tds', 'amount' => $tds, 'payment_date' => today()->toDateString()], null, $this->admin);
        $payments->record(['invoice_id' => $invoice->id, 'kind' => 'final', 'amount' => $balance - $tds, 'payment_date' => today()->toDateString(), 'mode' => 'UPI'], null, $this->admin);

        $this->assertSame('paid', $invoice->refresh()->payment_status);
        $this->assertSame('TDS', Payment::where('kind', 'tds')->value('mode'));
    }

    public function test_an_advance_is_applied_and_the_excess_kept_as_a_new_receipt(): void
    {
        $order = $this->salesOrder();
        $advance = app(PaymentService::class)->record(['sales_order_id' => $order->id, 'kind' => 'advance', 'amount' => 500000,
            'payment_date' => today()->toDateString(), 'mode' => 'RTGS'], null, $this->admin);

        $invoice = $this->finalInvoice($order, 1);
        app(PaymentService::class)->apply($advance, $invoice);

        $this->assertSame('paid', $invoice->refresh()->payment_status);
        $remainder = Payment::where('receipt_number', $advance->receipt_number.'-R1')->first();
        $this->assertNotNull($remainder);
        $this->assertNull($remainder->invoice_id);
        $this->assertEqualsWithDelta(500000, (float) $remainder->amount + (float) $advance->refresh()->amount, 0.01);
    }

    public function test_overdue_invoices_land_in_the_right_aging_bucket(): void
    {
        $invoice = $this->finalInvoice($this->salesOrder());
        $invoice->forceFill(['invoice_date' => today()->subDays(20), 'due_date' => today()->subDays(5)])->save();
        $invoice->recalculate();

        $this->assertSame('overdue', $invoice->refresh()->payment_status);
        $this->assertSame(20, $invoice->daysOutstanding());

        $this->get(route('admin.erp.receivables.index'))->assertOk()->assertSee($invoice->invoice_number);
        $csv = $this->get(route('admin.erp.receivables.index', ['export' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString($invoice->invoice_number, $csv);
    }

    public function test_accounting_exports_warn_before_exporting_twice(): void
    {
        $invoice = $this->finalInvoice($this->salesOrder());
        $range = ['from' => today()->subDay()->toDateString(), 'to' => today()->toDateString()];

        $first = $this->post(route('admin.erp.exports.download'), ['target' => 'tally', 'dataset' => 'sales'] + $range);
        $first->assertSessionHasNoErrors();
        $xml = $first->assertOk()->getContent();
        $this->assertStringContainsString('<VOUCHER', $xml);
        $this->assertStringContainsString($invoice->invoice_number, $xml);
        $this->assertNotNull($invoice->refresh()->last_exported_at);

        $this->post(route('admin.erp.exports.download'), ['target' => 'tally', 'dataset' => 'sales'] + $range)
            ->assertRedirect()->assertSessionHas('export_warning');

        $this->post(route('admin.erp.exports.download'), ['target' => 'tally', 'dataset' => 'sales', 'confirm_duplicates' => 1] + $range)->assertOk();

        // One last_exported_at stamp per record: already in Tally, so Zoho warns too until confirmed.
        $this->post(route('admin.erp.exports.download'), ['target' => 'zoho', 'dataset' => 'invoices'] + $range)->assertSessionHas('export_warning');
        $csv = $this->post(route('admin.erp.exports.download'), ['target' => 'zoho', 'dataset' => 'invoices', 'confirm_duplicates' => 1] + $range)->assertOk()->getContent();
        $this->assertStringContainsString($invoice->invoice_number, $csv);
        $this->assertDatabaseCount('export_batches', 3);
    }

    public function test_finance_sees_only_won_leads_and_distributors_only_their_own_orders(): void
    {
        $order = $this->salesOrder();
        $invoice = $this->finalInvoice($order);

        $finance = User::factory()->create();
        $finance->assignRole('finance_ops');
        $this->actingAs($finance)->get(route('admin.erp.invoices.show', $invoice))->assertOk();
        $this->actingAs($finance)->get(route('admin.crm.leads.show', $order->lead))->assertOk();

        $open = Lead::create(['reference' => 'RFQ-TEST-9', 'contact_name' => 'Open Lead', 'stage' => 'new_rfq', 'lead_source' => 'manual']);
        $this->actingAs($finance)->get(route('admin.crm.leads.show', $open))->assertForbidden();

        $distributor = Distributor::create(['company_name' => 'South Partner', 'status' => 'active']);
        $partner = User::factory()->create(['distributor_id' => $distributor->id]);
        $partner->assignRole('distributor');
        $this->actingAs($partner)->get(route('admin.erp.invoices.show', $invoice))->assertForbidden();
        $this->actingAs($partner)->get(route('admin.erp.sales-orders.show', $order))->assertForbidden();
        $this->actingAs($partner)->post(route('admin.erp.inventory.store', 'adjust'), [])->assertForbidden();
    }

    public function test_bulk_reassignment_moves_leads_and_notifies_owners(): void
    {
        $leads = collect(range(1, 2))->map(fn ($i) => Lead::create([
            'reference' => 'RFQ-BULK-'.$i, 'contact_name' => 'Lead '.$i, 'stage' => 'new_rfq', 'lead_source' => 'manual',
        ]));
        $sales = User::factory()->create(['email' => 'new-owner@atli.test']);
        $sales->assignRole('internal_sales');

        $this->post(route('admin.crm.leads.bulk-assign'), [
            'lead_ids' => $leads->pluck('id')->all(), 'assigned_user_id' => $sales->id, 'reason' => 'Territory rebalance',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertSame(2, Lead::where('assigned_user_id', $sales->id)->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'lead.reassigned']);
        $this->assertDatabaseHas('lead_emails', ['kind' => 'internal_alert']);
    }

    public function test_erp_pages_load_for_central_admin(): void
    {
        $order = $this->salesOrder();
        $this->finalInvoice($order, 1);

        $urls = array_map(fn ($r) => route('admin.erp.'.$r), ['sales-orders.index', 'dispatches.index', 'invoices.index', 'notes.index',
            'payments.index', 'receivables.index', 'inventory.index', 'inventory.movements', 'serials.index', 'exports.index']);
        $urls[] = route('admin.erp.sales-orders.show', $order);
        $urls[] = route('admin.erp.dispatches.create', $order);
        $urls[] = route('admin.erp.payments.create', ['order' => $order->id]);
        foreach (['in', 'transfer', 'adjust'] as $mode) {
            $urls[] = route('admin.erp.inventory.create', $mode);
        }

        $failed = [];
        foreach ($urls as $url) {
            $status = $this->get($url)->status();
            if ($status !== 200) {
                $failed[] = $status.' '.$url;
            }
        }
        $this->assertSame([], $failed);
    }
}
