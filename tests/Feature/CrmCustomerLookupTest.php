<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\Distributor;
use App\Models\Lead;
use App\Models\Product;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** New Lead form: type a name, company, mobile or email to pick an existing customer. */
class CrmCustomerLookupTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Product $camera;

    private State $tn;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->admin = User::factory()->create();
        $this->admin->assignRole('central_admin');
        $this->tn = State::where('gst_code', '33')->firstOrFail();

        $category = Category::create(['name' => 'Cameras', 'slug' => 'cameras', 'sort_order' => 1]);
        $this->camera = Product::create([
            'category_id' => $category->id, 'name' => 'ATL4500G', 'slug' => 'atl4500g', 'sku' => 'ATL4500G',
            'price' => 85000, 'sort_order' => 1, 'is_active' => true, 'gst_rate' => 18, 'hsn_sac' => '85258900',
        ]);
    }

    private function form(array $overrides = []): array
    {
        return array_replace_recursive([
            'lead_source' => 'phone',
            'contact' => ['full_name' => 'Vikram Malhotra', 'designation' => 'Project Manager', 'mobile' => '9810089007', 'email' => 'vikram@example.com'],
            'company' => ['name' => 'Capital Highways Ltd'],
            'location' => ['pincode' => '600083', 'state_id' => $this->tn->id, 'city' => 'Chennai'],
            'items' => [['product_id' => $this->camera->id, 'quantity' => 1]],
            'send_acknowledgement' => 0,
        ], $overrides);
    }

    private function lookup(User $user, string $q)
    {
        return $this->actingAs($user)->getJson(route('admin.crm.leads.customer-lookup', ['q' => $q]));
    }

    public function test_existing_customers_are_found_by_name_company_mobile_or_email(): void
    {
        $this->actingAs($this->admin)->post(route('admin.crm.leads.store'), $this->form())->assertSessionHasNoErrors();

        foreach (['vikr', 'Capital High', '98100', 'vikram@exa'] as $q) {
            $this->lookup($this->admin, $q)->assertOk()
                ->assertJsonCount(1, 'results')
                ->assertJsonPath('results.0.name', 'Vikram Malhotra')
                ->assertJsonPath('results.0.company', 'Capital Highways Ltd')
                ->assertJsonPath('results.0.mobile', '9810089007')
                ->assertJsonPath('results.0.pincode', '600083')
                ->assertJsonPath('results.0.state_id', $this->tn->id);
        }

        // Too short, no match, and LIKE wildcards are taken literally.
        $this->lookup($this->admin, 'v')->assertOk()->assertJsonCount(0, 'results');
        $this->lookup($this->admin, 'Nobody Here')->assertOk()->assertJsonCount(0, 'results');
        $this->lookup($this->admin, '%%')->assertOk()->assertJsonCount(0, 'results');
    }

    public function test_picking_an_existing_customer_links_the_new_lead_to_the_same_account(): void
    {
        $this->actingAs($this->admin)->post(route('admin.crm.leads.store'), $this->form())->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('admin.crm.leads.store'), $this->form([
            'items' => [['product_id' => $this->camera->id, 'quantity' => 3]],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(1, Account::count());
        $leads = Lead::orderBy('id')->get();
        $this->assertCount(2, $leads);
        $this->assertSame($leads[0]->account_id, $leads[1]->account_id);
        $this->assertSame($leads[0]->contact_id, $leads[1]->contact_id);
    }

    public function test_only_users_who_can_create_leads_may_search_and_distributors_see_only_their_own(): void
    {
        $this->actingAs($this->admin)->post(route('admin.crm.leads.store'), $this->form())->assertSessionHasNoErrors();

        $sales = User::factory()->create();
        $sales->assignRole('internal_sales');
        $this->lookup($sales, 'vikr')->assertOk()->assertJsonCount(1, 'results');

        $finance = User::factory()->create();
        $finance->assignRole('finance_ops');
        $this->lookup($finance, 'vikr')->assertForbidden();

        $distributor = Distributor::create(['company_name' => 'South Partner', 'status' => 'active']);
        $partner = User::factory()->create(['distributor_id' => $distributor->id]);
        $partner->assignRole('distributor');
        $this->lookup($partner, 'vikr')->assertOk()->assertJsonCount(0, 'results');

        // Once the customer's lead is routed to the distributor, they can find it.
        Lead::query()->update(['distributor_id' => $distributor->id]);
        $this->lookup($partner, 'vikr')->assertOk()->assertJsonCount(1, 'results');
    }
}
