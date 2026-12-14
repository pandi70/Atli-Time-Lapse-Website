<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Lead;
use App\Models\LeadEmail;
use App\Models\Product;
use App\Models\State;
use App\Models\User;
use App\Services\Crm\InboundMailProcessor;
use App\Support\Crm\India;
use App\Support\Crm\QuoteCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CrmTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Product $camera;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['crm.api.key' => 'test-key', 'crm.api.secret' => 'test-secret']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('central_admin');

        $category = Category::create(['name' => 'Cameras', 'slug' => 'cameras', 'sort_order' => 1]);
        $this->camera = Product::create([
            'category_id' => $category->id, 'name' => 'ATL4500G', 'slug' => 'atl4500g', 'sku' => 'ATL4500G',
            'price' => 85000, 'sort_order' => 1, 'is_active' => true, 'gst_rate' => 18, 'hsn_sac' => '85258900',
        ]);
    }

    private function ingest(array $payload, array $headers = [])
    {
        $body = json_encode($payload);
        $ts = (string) time();

        return $this->call('POST', route('api.v1.leads.ingest'), [], [], [], $this->transformHeadersToServerVars($headers + [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'X-API-Key' => 'test-key',
            'X-Timestamp' => $ts,
            'X-Signature' => hash_hmac('sha256', $ts.'.'.$body, 'test-secret'),
        ]), $body);
    }

    private function rfq(array $overrides = []): array
    {
        return array_replace_recursive([
            'lead_source' => 'website_rfq',
            'contact' => ['full_name' => 'Ravi Kumar', 'mobile' => '+91 98765 43210', 'email' => 'ravi@builder.in'],
            'company' => ['name' => 'Ravi Builders'],
            'location' => ['country' => 'IN', 'pincode' => '600083', 'state_code' => '33', 'city' => 'Chennai'],
            'items' => [['sku_code' => 'ATL4500G', 'quantity' => 2]],
        ], $overrides);
    }

    public function test_gst_is_split_within_state_and_igst_across_states(): void
    {
        $lines = [['quantity' => 2, 'unit_price' => 1000, 'gst_rate' => 18]];

        $intra = QuoteCalculator::calculate($lines, null, 0, '33', '33');
        $this->assertSame('intra', $intra['tax_type']);
        $this->assertEquals(180, $intra['cgst_total']);
        $this->assertEquals(180, $intra['sgst_total']);
        $this->assertEquals(0, $intra['igst_total']);
        $this->assertEquals(2360, $intra['grand_total']);

        $inter = QuoteCalculator::calculate($lines, 'percent', 10, '33', '29');
        $this->assertSame('inter', $inter['tax_type']);
        $this->assertEquals(1800, $inter['taxable_total']);
        $this->assertEquals(324, $inter['igst_total']);
        $this->assertEquals(2124, $inter['grand_total']);
    }

    public function test_indian_helpers_normalise_and_format(): void
    {
        $this->assertSame('9876543210', India::normalizeMobile('+91 98765-43210'));
        $this->assertNull(India::normalizeMobile('12345'));
        $this->assertSame('₹1,23,456.00', India::money(123456));
        $this->assertStringContainsString('Lakh', India::amountInWords(150000));
    }

    public function test_api_ingest_requires_a_valid_signature(): void
    {
        $this->postJson(route('api.v1.leads.ingest'), $this->rfq())->assertUnauthorized();

        $this->ingest($this->rfq(), ['X-Signature' => 'bad'])->assertUnauthorized();
    }

    public function test_api_ingest_creates_a_lead_and_suppresses_duplicates(): void
    {
        $first = $this->ingest($this->rfq())->assertCreated()->assertJsonPath('status', 'success');
        $ref = $first->json('lead_ref');
        $this->assertStringStartsWith('RFQ-', $ref);

        $lead = Lead::where('reference', $ref)->firstOrFail();
        $this->assertSame('new_rfq', $lead->stage);
        $this->assertSame(1, $lead->items()->count());

        $this->ingest($this->rfq())->assertOk()
            ->assertJsonPath('status', 'duplicate_suppressed')
            ->assertJsonPath('lead_ref', $ref);
        $this->assertSame(1, Lead::count());
    }

    public function test_api_ingest_rejects_a_pincode_from_another_state(): void
    {
        $this->ingest($this->rfq(['location' => ['state_code' => '29']]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['location.pincode'], 'errors');
    }

    public function test_website_quote_form_creates_a_crm_lead(): void
    {
        $this->get(route('request-quote'))->assertOk()->assertSee('name="state_id"', false)->assertSee('Tamil Nadu');

        $tn = State::byCode('33');

        $this->post(route('request-quote.store'), [
            'first_name' => 'Meena', 'last_name' => 'Iyer', 'business_email' => 'meena@site.in', 'phone' => '98765 11111',
            'company_name' => 'Iyer Constructions', 'product_id' => $this->camera->id, 'quantity' => 3,
            'country' => 'India', 'state_id' => $tn->id, 'city' => 'Chennai', 'postal_code' => '600083',
            'requirements' => 'Tower project, 18 months.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('quote_requests', ['business_email' => 'meena@site.in']);
        $lead = Lead::firstOrFail();
        $this->assertSame('website_rfq', $lead->lead_source);
        $this->assertSame(3, (int) $lead->items()->first()->quantity);
    }

    public function test_website_quote_form_shows_pincode_state_mismatch_on_the_form(): void
    {
        $ka = State::byCode('29');

        $this->post(route('request-quote.store'), [
            'first_name' => 'Meena', 'last_name' => 'Iyer', 'business_email' => 'meena@site.in', 'phone' => '98765 11111',
            'company_name' => 'Iyer Constructions', 'product_id' => $this->camera->id, 'quantity' => 1,
            'country' => 'India', 'state_id' => $ka->id, 'city' => 'Chennai', 'postal_code' => '600083',
            'requirements' => 'Tower project, 18 months.',
        ])->assertSessionHasErrors('postal_code');

        $this->assertSame(0, Lead::count());
    }

    public function test_inbound_reply_is_matched_to_its_lead_by_subject_token(): void
    {
        $ref = $this->ingest($this->rfq())->json('lead_ref');
        $lead = Lead::where('reference', $ref)->firstOrFail();

        $email = app(InboundMailProcessor::class)->process([
            'message_id' => '<reply-1@mail.example>',
            'from_email' => 'ravi@builder.in',
            'subject' => "Re: Your quote request [{$ref}]",
            'text' => 'Please send the quote.',
        ]);
        $this->assertSame($lead->id, $email->lead_id);

        $stranger = app(InboundMailProcessor::class)->process([
            'message_id' => '<other@mail.example>',
            'from_email' => 'someone@else.com',
            'subject' => 'Hello',
            'text' => 'General question',
        ]);
        $this->assertNull($stranger->lead_id);
        $this->assertTrue(LeadEmail::unmatched()->whereKey($stranger->id)->exists());
    }

    public function test_crm_pages_load_for_central_admin(): void
    {
        $ref = $this->ingest($this->rfq())->json('lead_ref');
        $lead = Lead::where('reference', $ref)->firstOrFail();

        $this->actingAs($this->admin);
        foreach (['admin.crm.dashboard', 'admin.crm.leads.index', 'admin.crm.leads.create', 'admin.crm.accounts.index',
            'admin.crm.settings.edit', 'admin.crm.audit.index', 'admin.crm.emails.unmatched', 'admin.crm.distributors.index', 'admin.crm.distributors.create', 'admin.crm.accounts.create', 'admin.crm.purchase-orders.index'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('admin.crm.leads.show', $lead))->assertOk()->assertSee($ref);
    }

    public function test_distributor_users_are_isolated_from_central_leads(): void
    {
        $ref = $this->ingest($this->rfq())->json('lead_ref');
        $lead = Lead::where('reference', $ref)->firstOrFail();

        $distributor = \App\Models\Distributor::create(['company_name' => 'South Partner', 'status' => 'active']);
        $partner = User::factory()->create(['distributor_id' => $distributor->id]);
        $partner->assignRole('distributor');
        $sales = User::factory()->create();
        $sales->assignRole('internal_sales');

        // A central lead: sales can work it, the distributor cannot.
        $this->actingAs($sales)->get(route('admin.crm.leads.show', $lead))->assertOk();
        $this->actingAs($sales)->get(route('admin.crm.settings.edit'))->assertForbidden();
        $this->actingAs($partner)->get(route('admin.crm.leads.show', $lead))->assertForbidden();
        $this->assertDatabaseHas('audit_logs', ['action' => 'security.forbidden_access']);

        // Routed to the distributor: now it is theirs and hidden from central sales.
        $lead->forceFill(['distributor_id' => $distributor->id])->save();
        $this->actingAs($partner)->get(route('admin.crm.leads.show', $lead))->assertOk();
        $this->actingAs($sales)->get(route('admin.crm.leads.show', $lead))->assertForbidden();
    }

    public function test_a_quote_draft_is_built_from_the_lead_and_renders_as_pdf(): void
    {
        $ref = $this->ingest($this->rfq())->json('lead_ref');
        $lead = Lead::where('reference', $ref)->firstOrFail();

        $this->actingAs($this->admin);
        $service = app(\App\Services\Crm\QuoteService::class);
        $quote = $service->draftFor($lead);

        $this->assertTrue($quote->isDraft());
        $this->assertSame(1, $quote->items()->count());
        $this->assertSame($quote->id, $service->draftFor($lead)->id, 'An open draft is reused, not duplicated.');

        $this->get(route('admin.crm.quotes.edit', $quote))->assertOk();
        $pdf = $service->renderPdf($quote, null, false)->output();
        $this->assertStringStartsWith('%PDF', $pdf);
    }
}
