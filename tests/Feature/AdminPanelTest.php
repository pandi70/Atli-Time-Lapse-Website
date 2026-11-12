<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\PartnerApplication;
use App\Models\QuoteRequest;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\WarrantyRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->admin = User::factory()->create(['name' => 'Asha Admin']);
    }

    public function test_public_forms_are_stored_in_the_admin_inbox(): void
    {
        $this->post(route('contact.store'), ['name' => 'Ravi', 'email' => 'ravi@example.com', 'message' => 'Hello there'])
            ->assertRedirect();
        $this->post(route('service.store'), [
            'name' => 'Meena', 'email' => 'meena@example.com', 'phone' => '+91 99999 00000',
            'request_type' => 'Repair / technical issue', 'message' => 'Camera offline',
        ])->assertRedirect();
        $this->post(route('warranty.store'), [
            'name' => 'Kumar', 'email' => 'kumar@example.com', 'phone' => '12345', 'model' => 'ATL 500',
            'serial_number' => 'SN-001', 'purchase_date' => now()->subMonth()->toDateString(), 'purchased_from' => 'ATLI India',
        ])->assertRedirect();

        $this->assertDatabaseHas('contact_messages', ['email' => 'ravi@example.com', 'status' => 'new', 'source' => 'contact']);
        $this->assertDatabaseHas('service_requests', ['email' => 'meena@example.com', 'status' => 'new']);
        $this->assertDatabaseHas('warranty_registrations', ['serial_number' => 'SN-001', 'status' => 'new']);
    }

    public function test_every_admin_page_renders(): void
    {
        $contact = ContactMessage::create(['name' => 'Ravi', 'email' => 'ravi@example.com', 'message' => 'Hi']);
        $service = ServiceRequest::create(['name' => 'Meena', 'email' => 'm@example.com', 'phone' => '1', 'request_type' => 'Maintenance visit', 'message' => 'x']);
        $warranty = WarrantyRegistration::create(['name' => 'K', 'email' => 'k@example.com', 'phone' => '1', 'model' => 'ATL', 'serial_number' => 'S1', 'purchase_date' => '2026-01-01', 'purchased_from' => 'Dealer']);
        $quote = QuoteRequest::create(['first_name' => 'A', 'last_name' => 'B', 'business_email' => 'a@example.com', 'company_name' => 'Acme', 'country' => 'IN', 'city' => 'Chennai', 'requirements' => 'x', 'status' => 'new']);
        $partner = PartnerApplication::create(['name' => 'P', 'business_email' => 'p@example.com', 'company_name' => 'Partner Co', 'region' => 'India', 'partner_type' => 'Reseller', 'status' => 'new']);

        $this->actingAs($this->admin);

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Good')->assertSee('5 new items', false)->assertSee('Partner Co');

        foreach (['contact-messages' => $contact, 'service-requests' => $service, 'warranty-registrations' => $warranty] as $key => $item) {
            $this->get(route("admin.$key.index"))->assertOk();
            $this->get(route("admin.$key.index", ['status' => 'new', 'search' => 'a']))->assertOk();
            $this->get(route("admin.$key.show", $item))->assertOk()->assertSee('Internal notes');
        }

        $this->get(route('admin.quote-requests.index', ['status' => 'new']))->assertOk()->assertSee('Acme');
        $this->get('/admin/quote-requests/'.$quote->id.'/edit')->assertNotFound();
        $this->get(route('admin.partner-applications.index', ['status' => 'closed']))->assertOk()->assertDontSee('Partner Co</a>', false);
        $this->get('/admin/partner-applications/'.$partner->id.'/edit')->assertNotFound();

        // The view (eye) button opens a read-only details page with an email reply option and no edit form.
        $this->get(route('admin.partner-applications.show', $partner))->assertOk()
            ->assertSee('Partner Co')->assertSee('Reply by email')->assertSee('data-reply-open', false)
            ->assertDontSee('name="company_name"', false);
        $this->get(route('admin.quote-requests.show', $quote))->assertOk()
            ->assertSee('Project requirements')->assertSee('Reply by email')->assertDontSee('name="first_name"', false);
        $this->get(route('admin.partner-applications.index'))->assertSee(route('admin.partner-applications.show', $partner));

        foreach (['admin.users.index', 'admin.users.create', 'admin.profile.edit', 'admin.products.index', 'admin.categories.index',
            'admin.regions.index', 'admin.company-settings.edit', 'admin.email-settings.edit'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('admin.users.edit', $this->admin))->assertOk();
    }

    public function test_inbox_status_and_notes_can_be_updated(): void
    {
        $service = ServiceRequest::create(['name' => 'Meena', 'email' => 'm@example.com', 'phone' => '1', 'request_type' => 'Maintenance visit', 'message' => 'x', 'admin_notes' => 'keep me']);
        $this->actingAs($this->admin);

        // Quick status button: notes must survive.
        $this->put(route('admin.service-requests.update', $service), ['status' => 'in_progress'])->assertRedirect();
        $this->assertSame('in_progress', $service->fresh()->status);
        $this->assertSame('keep me', $service->fresh()->admin_notes);

        $this->put(route('admin.service-requests.update', $service), ['status' => 'resolved', 'admin_notes' => 'Visited site'])->assertRedirect();
        $this->assertSame('Visited site', $service->fresh()->admin_notes);

        $this->put(route('admin.service-requests.update', $service), ['status' => 'bogus'])->assertSessionHasErrors('status');

        $this->delete(route('admin.service-requests.destroy', $service))->assertRedirect(route('admin.service-requests.index'));
        $this->assertModelMissing($service);
    }

    public function test_lead_status_and_notes_can_be_updated_from_details_page(): void
    {
        $partner = PartnerApplication::create(['name' => 'P', 'business_email' => 'p@example.com', 'company_name' => 'Partner Co', 'region' => 'India', 'partner_type' => 'Reseller', 'status' => 'new']);
        $quote = QuoteRequest::create(['first_name' => 'A', 'last_name' => 'B', 'business_email' => 'a@example.com', 'company_name' => 'Acme', 'country' => 'IN', 'city' => 'Chennai', 'requirements' => 'x', 'status' => 'new']);
        $this->actingAs($this->admin);

        $this->put(route('admin.partner-applications.status', $partner), ['status' => 'contacted', 'admin_notes' => 'Called them'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('contacted', $partner->fresh()->status);
        $this->assertSame('Called them', $partner->fresh()->admin_notes);

        $this->put(route('admin.quote-requests.status', $quote), ['status' => 'closed'])->assertSessionHasNoErrors();
        $this->assertSame('closed', $quote->fresh()->status);
    }

    public function test_product_form_offers_spec_templates_and_saves_specs_in_order(): void
    {
        $category = \App\Models\Category::create(['name' => 'Cameras', 'slug' => 'cameras', 'sort_order' => 1]);
        $this->actingAs($this->admin);

        $this->get(route('admin.products.create'))->assertOk()
            ->assertSee('Time-lapse camera')->assertSee('Add more spec')->assertSee('data-spec-template="camera"', false);

        $this->post(route('admin.products.store'), [
            'category_id' => $category->id, 'name' => 'Test Cam', 'slug' => 'test-cam', 'price' => 100, 'sort_order' => 1, 'is_active' => 1,
            'specs_keys' => ['Weight', '', 'Resolution'],
            'specs_values' => ['900 g', 'ignored', '4K'],
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.products.index'));

        $product = \App\Models\Product::where('slug', 'test-cam')->firstOrFail();
        $this->assertSame(['Weight' => '900 g', 'Resolution' => '4K'], $product->specs);
        $this->get(route('admin.products.edit', $product))->assertOk()->assertSee('value="Resolution"', false);
    }

    public function test_reply_shows_error_when_smtp_is_not_configured(): void
    {
        $contact = ContactMessage::create(['name' => 'Ravi Kumar', 'email' => 'ravi@example.com', 'message' => 'Hi']);
        $this->actingAs($this->admin);

        $this->get(route('admin.contact-messages.show', $contact))->assertOk()
            ->assertSee('data-reply-open', false)
            ->assertDontSee('id="replyModal"', false)
            ->assertSee('Email is not configured');

        $this->post(route('admin.inbox.reply', ['contact-messages', $contact->id]), [
            'reply_to' => 'ravi@example.com', 'reply_subject' => 'Hi', 'reply_message' => 'Hello',
        ])->assertSessionHas('error');
        Mail::assertNothingSent();
    }

    public function test_reply_is_sent_with_default_template_when_smtp_is_configured(): void
    {
        \App\Models\CompanySetting::current()->update(['company_name' => 'ATLI India', 'mail_host' => 'smtp.example.com', 'mail_from_address' => 'noreply@example.com']);
        $quote = QuoteRequest::create(['first_name' => 'Arjun', 'last_name' => 'Mehta', 'business_email' => 'arjun@example.com', 'company_name' => 'Prestige', 'country' => 'IN', 'city' => 'Bengaluru', 'requirements' => '32-floor tower', 'status' => 'new']);
        $this->actingAs($this->admin);

        $this->get(route('admin.quote-requests.show', $quote))->assertOk()
            ->assertSee('id="replyModal"', false)
            ->assertSee('Your quote request - ATLI India')
            ->assertSee('Dear Arjun,')
            ->assertSee('32-floor tower');

        $this->post(route('admin.inbox.reply', ['quote-requests', $quote->id]), [
            'reply_to' => 'arjun@example.com', 'reply_subject' => 'Your quote', 'reply_message' => "Dear Arjun,\nPrice is 10,000.", 'mark_status' => 1, 'copy_me' => 1,
        ])->assertSessionHasNoErrors()->assertSessionHas('status');

        Mail::assertSent(\App\Mail\AdminReply::class, fn ($mail) => $mail->hasTo('arjun@example.com')
            && $mail->hasBcc($this->admin->email) && $mail->replySubject === 'Your quote');
        $this->assertSame('contacted', $quote->fresh()->status);
        $this->assertStringContainsString('Email reply sent by Asha Admin to arjun@example.com', $quote->fresh()->admin_notes);

        $this->post(route('admin.inbox.reply', ['unknown', 1]), [])->assertNotFound();
    }

    public function test_admin_users_can_be_managed_but_not_self_deleted(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.users.store'), [
            'name' => 'New Admin', 'email' => 'new@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertRedirect(route('admin.users.index'));
        $other = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('secret123', $other->password));

        // Blank password on update keeps the old one.
        $this->put(route('admin.users.update', $other), ['name' => 'Renamed', 'email' => 'new@example.com', 'password' => '', 'password_confirmation' => ''])
            ->assertRedirect();
        $this->assertTrue(Hash::check('secret123', $other->fresh()->password));

        $this->delete(route('admin.users.destroy', $this->admin))->assertSessionHas('error');
        $this->assertModelExists($this->admin);

        $this->delete(route('admin.users.destroy', $other))->assertRedirect(route('admin.users.index'));
        $this->assertModelMissing($other);
    }

    public function test_profile_and_password_can_be_changed(): void
    {
        $this->actingAs($this->admin);

        $this->put(route('admin.profile.update'), ['name' => 'Asha K', 'email' => 'asha@example.com'])->assertSessionHasNoErrors();
        $this->assertSame('asha@example.com', $this->admin->fresh()->email);

        $this->put(route('admin.profile.password'), ['current_password' => 'wrong', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertSessionHasErrors('current_password');

        $this->put(route('admin.profile.password'), ['current_password' => 'password', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('newpass123', $this->admin->fresh()->password));
    }
}
