<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Lead;
use App\Models\LeadEmail;
use App\Models\Payment;
use App\Models\ProformaInvoice;
use App\Models\Product;
use App\Models\Quote;
use App\Models\User;
use App\Models\WhatsappMessage;
use App\Services\Crm\PurchaseOrderService;
use App\Services\Crm\QuoteService;
use App\Services\Crm\WhatsAppService;
use App\Services\Erp\PaymentService;
use App\Services\Erp\SalesOrderService;
use App\Support\Crm\Pipeline;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** SRS §5.2 hard-gate approvals, FR-2P-3.2 PI against the active quote, §5.7 WhatsApp Business API. */
class Phase2CompletionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $sales;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake(config('crm.disk'));
        config(['crm.api.key' => 'test-key', 'crm.api.secret' => 'test-secret', 'whatsapp.enabled' => false]);

        $this->admin = User::factory()->create(['email' => 'admin@atli.test']);
        $this->admin->assignRole('central_admin');
        $this->sales = User::factory()->create(['email' => 'sales@atli.test']);
        $this->sales->assignRole('internal_sales');

        $category = Category::create(['name' => 'Cameras', 'slug' => 'cameras', 'sort_order' => 1]);
        Product::create([
            'category_id' => $category->id, 'name' => 'ATL4500G', 'slug' => 'atl4500g', 'sku' => 'ATL4500G',
            'price' => 85000, 'floor_price' => 80000, 'sort_order' => 1, 'is_active' => true, 'gst_rate' => 18, 'hsn_sac' => '85258900',
        ]);
    }

    private function lead(): Lead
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

        return Lead::where('reference', $ref)->firstOrFail();
    }

    /** Draft quote with one line priced below its ₹80,000 floor. */
    private function belowFloorQuote(Lead $lead): Quote
    {
        $this->actingAs($this->sales);
        $service = app(QuoteService::class);
        $quote = $service->draftFor($lead);
        $item = $quote->items->first();

        return $service->saveDraft($quote, [
            'lock_version' => $quote->lock_version, 'issue_date' => today()->toDateString(), 'valid_until' => today()->addDays(15)->toDateString(),
            'buyer_name' => 'Ravi Builders', 'billing_address' => 'Chennai', 'billing_state_id' => $quote->billing_state_id,
            'terms' => \App\Models\CrmSetting::current()->standard_terms,
            'items' => [['product_id' => $item->product_id, 'sku_code' => 'ATL4500G', 'name' => 'ATL4500G', 'hsn_sac' => '85258900',
                'quantity' => 2, 'unit_price' => 75000, 'gst_rate' => 18]],
        ]);
    }

    private function email(): array
    {
        return ['to' => 'ravi@builder.in', 'subject' => 'Your quotation', 'message' => 'Please find our quote attached.'];
    }

    // ------------------------------------------------------------------ §5.2 hard-gate approvals

    public function test_a_below_floor_quote_is_blocked_until_central_admin_approves_and_then_auto_sent(): void
    {
        $lead = $this->lead();
        $quote = $this->belowFloorQuote($lead);
        $this->assertTrue($quote->is_below_floor_price);

        $this->actingAs($this->sales)->get(route('admin.crm.quotes.compose', $quote))
            ->assertOk()->assertSee('Submit for Central Admin approval');
        $this->actingAs($this->sales)->post(route('admin.crm.quotes.send', $quote), $this->email() + ['confirm_deviation' => 1])
            ->assertSessionHasErrors('quote');
        $this->assertTrue($quote->refresh()->isDraft());

        $this->actingAs($this->sales)->post(route('admin.crm.quotes.submit-approval', $quote), $this->email())->assertSessionHasNoErrors();
        $quote->refresh();
        $this->assertTrue($quote->isPendingApproval());
        $this->assertSame($this->sales->id, $quote->approval_requested_by);
        $this->assertSame(Pipeline::PENDING_APPROVAL, $lead->refresh()->stage);

        // Central Admin is alerted with the floor variance.
        $alert = LeadEmail::where('kind', 'internal_alert')->where('subject', 'like', 'Approval needed%')->first();
        $this->assertNotNull($alert);
        $this->assertContains('admin@atli.test', $alert->to);
        $this->assertStringContainsString('floor-price variance', $alert->body_html);

        // Locked while pending.
        try {
            app(QuoteService::class)->saveDraft($quote, ['lock_version' => $quote->lock_version]);
            $this->fail('A pending quote must not be editable.');
        } catch (ValidationException) {
        }
        $this->actingAs($this->sales)->get(route('admin.crm.approvals.index'))->assertForbidden();

        $this->actingAs($this->admin)->get(route('admin.crm.approvals.index'))->assertOk()->assertSee($quote->label());
        $this->actingAs($this->admin)->post(route('admin.crm.quotes.decide', $quote), ['decision' => 'approve', 'approval_remarks' => 'Strategic account'])
            ->assertSessionHas('status');

        $quote->refresh();
        $this->assertSame('approved', $quote->approval_status);
        $this->assertSame('sent', $quote->status, 'Approval auto-sends the stored email.');
        $this->assertSame(Pipeline::QUOTE_SENT, $lead->refresh()->stage);
        $this->assertTrue(LeadEmail::where('kind', 'quote')->where('quote_id', $quote->id)->exists());
        $this->assertTrue(LeadEmail::where('subject', 'like', '%approved%')->whereJsonContains('to', 'sales@atli.test')->exists());
    }

    public function test_rejection_needs_remarks_returns_the_lead_to_review_and_an_edit_clears_the_decision(): void
    {
        $lead = $this->lead();
        $quote = $this->belowFloorQuote($lead);
        app(QuoteService::class)->submitForApproval($quote, $this->sales, $this->email());

        $this->actingAs($this->admin)->post(route('admin.crm.quotes.decide', $quote), ['decision' => 'reject'])
            ->assertSessionHasErrors('approval_remarks');
        $this->actingAs($this->admin)->post(route('admin.crm.quotes.decide', $quote), ['decision' => 'reject', 'approval_remarks' => 'Below floor by too much'])
            ->assertSessionHasNoErrors();

        $quote->refresh();
        $this->assertSame('rejected', $quote->approval_status);
        $this->assertTrue($quote->isDraft());
        $this->assertSame(Pipeline::UNDER_REVIEW, $lead->refresh()->stage);

        // Deciding twice is refused.
        $this->actingAs($this->admin)->post(route('admin.crm.quotes.decide', $quote), ['decision' => 'approve'])->assertSessionHasErrors('quote');

        // Editing the rejected draft clears the decision so it can be resubmitted.
        $this->actingAs($this->sales);
        $edited = $this->belowFloorQuote($lead);
        $this->assertSame('not_required', $edited->approval_status);
    }

    // ------------------------------------------------------------------ FR-2P-3.2 PI against the active quote

    public function test_a_proforma_can_be_raised_on_the_active_quote_and_moves_to_the_sales_order(): void
    {
        $lead = $this->lead();
        $this->actingAs($this->admin);
        $quote = app(QuoteService::class)->draftFor($lead);

        $this->post(route('admin.erp.proforma.quote', $quote), ['valid_days' => 15])->assertSessionHasErrors('proforma');

        $quote->forceFill(['status' => 'sent', 'is_active' => true])->save();
        $this->post(route('admin.erp.proforma.quote', $quote), ['advance_percent' => 50, 'valid_days' => 15])->assertSessionHasNoErrors();

        $pi = ProformaInvoice::firstOrFail();
        $this->assertSame($quote->id, $pi->quote_id);
        $this->assertNull($pi->sales_order_id);
        $this->assertEqualsWithDelta((float) $quote->grand_total / 2, (float) $pi->amount_requested, 1);
        $this->get(route('admin.crm.quotes.show', $quote))->assertOk()->assertSee($pi->pi_number);
        $this->assertStringStartsWith('%PDF', $this->get(route('admin.erp.proforma.pdf', $pi))->getContent());

        $advance = app(PaymentService::class)->record(['proforma_invoice_id' => $pi->id, 'kind' => 'advance', 'amount' => 50000,
            'payment_date' => today()->toDateString(), 'mode' => 'NEFT'], null, $this->admin);
        $this->assertNull($advance->sales_order_id);

        $po = app(PurchaseOrderService::class)->record($lead, [
            'quote_id' => $quote->id, 'po_number' => 'PO-9', 'po_date' => today()->toDateString(),
            'po_value' => $quote->grand_total, 'shipping_address' => 'Chennai',
        ], UploadedFile::fake()->create('po.pdf', 20, 'application/pdf'), $this->admin);
        $order = app(SalesOrderService::class)->fromPurchaseOrder($po, $this->admin);

        $this->assertSame($order->id, $pi->refresh()->sales_order_id);
        $this->assertSame($order->id, Payment::find($advance->id)->sales_order_id, 'The advance follows the order so it can be applied to its invoice.');
    }

    // ------------------------------------------------------------------ §5.7 WhatsApp Business API

    private function enableWhatsApp(): void
    {
        config([
            'whatsapp.enabled' => true, 'whatsapp.phone_number_id' => '1234567890', 'whatsapp.access_token' => 'token',
            'whatsapp.app_secret' => 'app-secret', 'whatsapp.verify_token' => 'verify-me',
        ]);
        Http::fake([
            'graph.facebook.com/*/media' => Http::response(['id' => 'MEDIA-1']),
            'graph.facebook.com/*/messages' => fn () => Http::response(['messages' => [['id' => 'wamid.OUT.'.\Illuminate\Support\Str::random(10)]]]),
        ]);
    }

    private function webhook(array $payload, ?string $secret = 'app-secret')
    {
        $body = json_encode($payload);

        return $this->call('POST', route('api.v1.whatsapp.webhook'), [], [], [], $this->transformHeadersToServerVars(array_filter([
            'Content-Type' => 'application/json',
            'X-Hub-Signature-256' => $secret ? 'sha256='.hash_hmac('sha256', $body, $secret) : null,
        ])), $body);
    }

    private function inbound(string $from, string $id, string $text): array
    {
        return ['entry' => [['changes' => [['value' => [
            'contacts' => [['wa_id' => $from, 'profile' => ['name' => 'Ravi']]],
            'messages' => [['from' => $from, 'id' => $id, 'type' => 'text', 'text' => ['body' => $text]]],
        ]]]]]];
    }

    public function test_whatsapp_is_a_no_op_until_configured(): void
    {
        Http::fake();
        $lead = $this->lead();

        $this->assertNull(app(WhatsAppService::class)->sendTemplate($lead, 'rfq_ack', ['a', 'b', 'c']));
        Http::assertNothingSent();
        $this->actingAs($this->admin)->get(route('admin.crm.whatsapp.index'))->assertOk()->assertSee('Not active');
    }

    public function test_a_new_lead_gets_a_whatsapp_rfq_acknowledgement(): void
    {
        $this->enableWhatsApp();
        $lead = $this->lead();

        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/1234567890/messages')
            && $r['to'] === '919876543210' && $r['template']['name'] === 'rfq_acknowledgement'
            && $r['template']['components'][0]['parameters'][1]['text'] === $lead->reference
            && $r->hasHeader('Authorization', 'Bearer token'));

        $message = WhatsappMessage::firstOrFail();
        $this->assertSame('sent', $message->status);
        $this->assertStringStartsWith('wamid.OUT', $message->wamid);
        $this->assertTrue($lead->activities()->where('type', 'whatsapp')->exists());
    }

    public function test_the_quote_pdf_is_uploaded_and_sent_as_a_document_template(): void
    {
        $this->enableWhatsApp();
        $lead = $this->lead();
        $this->actingAs($this->admin);
        $quote = app(QuoteService::class)->draftFor($lead);

        $this->post(route('admin.crm.quotes.send', $quote), $this->email() + ['whatsapp' => 1])->assertSessionHasNoErrors();

        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/media'));
        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/messages') && ($r['template']['name'] ?? null) === 'quote_delivery'
            && $r['template']['components'][0]['parameters'][0]['document']['id'] === 'MEDIA-1');
        $this->assertSame('sent', WhatsappMessage::where('context', 'quote_pdf')->value('status'));
    }

    public function test_webhook_verifies_signatures_and_threads_replies_into_the_lead(): void
    {
        $this->enableWhatsApp();
        $lead = $this->lead();

        $this->get(route('api.v1.whatsapp.verify', ['hub.mode' => 'subscribe', 'hub.verify_token' => 'verify-me', 'hub.challenge' => '42']))
            ->assertOk()->assertSee('42');
        $this->get(route('api.v1.whatsapp.verify', ['hub.mode' => 'subscribe', 'hub.verify_token' => 'wrong', 'hub.challenge' => '42']))->assertForbidden();

        $this->webhook($this->inbound('919876543210', 'wamid.IN1', 'Can you do 80k?'), 'wrong-secret')->assertUnauthorized();
        $this->webhook($this->inbound('919876543210', 'wamid.IN1', 'Can you do 80k?'))->assertOk();
        $this->webhook($this->inbound('919876543210', 'wamid.IN1', 'Can you do 80k?'))->assertOk(); // Meta retry

        $this->assertSame(1, WhatsappMessage::where('direction', 'in')->count());
        $in = WhatsappMessage::where('wamid', 'wamid.IN1')->first();
        $this->assertSame($lead->id, $in->lead_id);
        $lead->refresh();
        $this->assertNotNull($lead->last_whatsapp_in_at);
        $this->assertNotNull($lead->unread_reply_at);
        $this->assertTrue($lead->activities()->where('body', 'Can you do 80k?')->exists());

        // Delivery receipts move forward only.
        $out = WhatsappMessage::where('direction', 'out')->first();
        $receipt = fn ($state) => ['entry' => [['changes' => [['value' => ['statuses' => [['id' => $out->wamid, 'status' => $state]]]]]]]];
        $this->webhook($receipt('read'))->assertOk();
        $this->webhook($receipt('delivered'))->assertOk();
        $this->assertSame('read', $out->refresh()->status);

        // The reply opened the 24-hour window: free text is now allowed.
        $this->actingAs($this->sales)->post(route('admin.crm.leads.whatsapp.send', $lead), ['mode' => 'text', 'text' => 'Yes, revised quote coming.'])
            ->assertSessionHasNoErrors();
        Http::assertSent(fn (HttpRequest $r) => ($r['type'] ?? null) === 'text' && $r['text']['body'] === 'Yes, revised quote coming.');
        $this->actingAs($this->sales)->get(route('admin.crm.leads.show', $lead))->assertOk()->assertSee('Can you do 80k?');
    }

    public function test_free_text_is_refused_outside_the_window_and_unknown_numbers_go_to_the_inbox(): void
    {
        $this->enableWhatsApp();
        $lead = $this->lead();

        $this->actingAs($this->sales)->post(route('admin.crm.leads.whatsapp.send', $lead), ['mode' => 'text', 'text' => 'Hello'])
            ->assertSessionHasErrors('whatsapp');

        $this->webhook($this->inbound('919000000001', 'wamid.X', 'Price for 10 cameras?'))->assertOk();
        $stray = WhatsappMessage::where('wamid', 'wamid.X')->first();
        $this->assertNull($stray->lead_id);

        $this->actingAs($this->sales)->get(route('admin.crm.whatsapp.index'))->assertOk()->assertSee('Price for 10 cameras?');
        $this->actingAs($this->sales)->post(route('admin.crm.whatsapp.link', $stray), ['reference' => $lead->reference])->assertSessionHasNoErrors();
        $this->assertSame($lead->id, $stray->refresh()->lead_id);
    }

    public function test_po_reminders_go_out_once_per_follow_up_date(): void
    {
        $this->enableWhatsApp();
        $lead = $this->lead();
        $this->actingAs($this->admin);
        $quote = app(QuoteService::class)->draftFor($lead);
        $quote->forceFill(['status' => 'sent', 'is_active' => true])->save();
        $lead->forceFill(['stage' => Pipeline::VERBAL, 'po_follow_up_date' => today()])->save();

        $this->artisan('crm:whatsapp-reminders')->assertSuccessful();
        $this->artisan('crm:whatsapp-reminders')->assertSuccessful();

        $this->assertSame(1, WhatsappMessage::where('context', 'po_reminder')->count());
        Http::assertSent(fn (HttpRequest $r) => ($r['template']['name'] ?? null) === 'po_reminder');
    }
}
