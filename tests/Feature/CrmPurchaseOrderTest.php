<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Lead;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\State;
use App\Models\User;
use App\Services\Crm\QuoteService;
use App\Support\Crm\Pipeline;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Recording a customer PO manually from the Purchase Orders list. */
class CrmPurchaseOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake(config('crm.disk'));

        $this->admin = User::factory()->create();
        $this->admin->assignRole('central_admin');
    }

    private function lead(string $name, string $mobile, bool $sentQuote): Lead
    {
        $tn = State::where('gst_code', '33')->firstOrFail();
        $category = Category::firstOrCreate(['slug' => 'cameras'], ['name' => 'Cameras', 'sort_order' => 1]);
        $camera = Product::firstOrCreate(['sku' => 'ATL4500G'], [
            'category_id' => $category->id, 'name' => 'ATL4500G', 'slug' => 'atl4500g',
            'price' => 85000, 'sort_order' => 1, 'is_active' => true, 'gst_rate' => 18, 'hsn_sac' => '85258900',
        ]);

        $this->actingAs($this->admin)->post(route('admin.crm.leads.store'), [
            'lead_source' => 'phone',
            'contact' => ['full_name' => $name, 'mobile' => $mobile, 'email' => "m$mobile@example.com"],
            'company' => ['name' => "$name Builders"],
            'location' => ['pincode' => '600083', 'state_id' => $tn->id, 'city' => 'Chennai'],
            'items' => [['product_id' => $camera->id, 'quantity' => 1]],
            'send_acknowledgement' => 0,
        ])->assertSessionHasNoErrors();

        $lead = Lead::where('mobile', $mobile)->firstOrFail();
        if ($sentQuote) {
            app(QuoteService::class)->draftFor($lead)->forceFill(['status' => 'sent', 'is_active' => true])->save();
        }

        return $lead;
    }

    public function test_new_po_lists_only_open_leads_with_a_sent_quote_and_records_the_po(): void
    {
        $ready = $this->lead('Ravi', '9876500001', sentQuote: true);
        $noQuote = $this->lead('Kumar', '9876500002', sentQuote: false);

        $this->actingAs($this->admin)->get(route('admin.crm.purchase-orders.index'))
            ->assertOk()->assertSee(route('admin.crm.purchase-orders.pick'));

        $this->get(route('admin.crm.purchase-orders.pick'))->assertOk()
            ->assertSee($ready->reference)->assertDontSee($noQuote->reference);
        $this->get(route('admin.crm.purchase-orders.pick', ['q' => 'Kumar']))->assertOk()->assertDontSee($ready->reference);

        // Step 2 is the usual PO form; Back returns to the picker.
        $this->get(route('admin.crm.purchase-orders.create', [$ready, 'from' => 'list']))->assertOk()
            ->assertSee(route('admin.crm.purchase-orders.pick'));

        $quote = $ready->quotes()->first();
        $this->post(route('admin.crm.purchase-orders.store', $ready), [
            'quote_id' => $quote->id,
            'po_number' => 'PO/2026/101',
            'po_date' => today()->toDateString(),
            'po_value' => $quote->grand_total,
            'shipping_address' => 'Site office, Chennai 600083',
            'po_file' => UploadedFile::fake()->createWithContent('po.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF"),
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.crm.leads.show', $ready));

        $this->assertSame(Pipeline::WON, $ready->fresh()->stage);
        $this->assertSame(1, PurchaseOrder::where('po_number', 'PO/2026/101')->count());

        // Once won, the lead no longer appears in the picker.
        $this->get(route('admin.crm.purchase-orders.pick'))->assertOk()->assertDontSee($ready->reference);
    }

    public function test_distributors_pick_only_from_their_own_leads(): void
    {
        $central = $this->lead('Ravi', '9876500001', sentQuote: true);
        $routed = $this->lead('Kumar', '9876500002', sentQuote: true);

        $distributor = \App\Models\Distributor::create(['company_name' => 'South Partner', 'status' => 'active']);
        $routed->forceFill(['distributor_id' => $distributor->id])->save();
        $partner = User::factory()->create(['distributor_id' => $distributor->id]);
        $partner->assignRole('distributor');

        $this->actingAs($partner)->get(route('admin.crm.purchase-orders.pick'))->assertOk()
            ->assertSee($routed->reference)->assertDontSee($central->reference);
        $this->actingAs($partner)->get(route('admin.crm.purchase-orders.create', $central))->assertForbidden();
    }
}
