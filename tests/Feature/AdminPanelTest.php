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
        $this->admin->assignRole('central_admin');
    }

    public function test_public_forms_are_stored_in_the_admin_inbox(): void
    {
        $this->post(route('contact.store'), ['first_name' => 'Ravi', 'last_name' => 'Kumar', 'email' => 'ravi@example.com', 'phone' => '+91 98765 43210', 'message' => 'Hello there'])
            ->assertRedirect();
        $this->post(route('service.store'), [
            'first_name' => 'Meena', 'last_name' => 'Iyer', 'email' => 'meena@example.com', 'phone' => '+91 99999 00000',
            'request_type' => 'Repair / technical issue', 'message' => 'Camera offline',
        ])->assertRedirect();
        $category = \App\Models\Category::create(['name' => 'Cameras', 'slug' => 'construction-cameras', 'sort_order' => 1]);
        \App\Models\Product::create(['category_id' => $category->id, 'name' => 'ATL4500G', 'slug' => 'atl4500g', 'price' => 779, 'sort_order' => 1, 'is_active' => true]);

        $this->post(route('warranty.store'), [
            'first_name' => 'Kumar', 'last_name' => 'Raj', 'email' => 'kumar@example.com', 'phone' => '+91 98765 43210', 'model' => 'ATL4500G',
            'serial_number' => 'SN-001', 'purchase_date' => now()->subMonth()->toDateString(), 'purchased_from' => 'ATLI India',
        ])->assertRedirect();

        $this->assertDatabaseHas('contact_messages', ['email' => 'ravi@example.com', 'name' => 'Ravi Kumar', 'first_name' => 'Ravi', 'last_name' => 'Kumar', 'phone' => '+91 98765 43210', 'status' => 'new', 'source' => 'contact']);
        $this->assertDatabaseHas('service_requests', ['email' => 'meena@example.com', 'status' => 'new']);
        $this->assertDatabaseHas('warranty_registrations', ['serial_number' => 'SN-001', 'status' => 'new']);
    }

    public function test_notifications_can_be_cleared_without_changing_inbox_status(): void
    {
        $old = ContactMessage::create(['name' => 'Ravi Kumar', 'email' => 'ravi@example.com', 'message' => 'Hello there', 'status' => 'new']);
        $this->actingAs($this->admin);

        $this->get(route('admin.dashboard'))->assertSee('Clear all')->assertSee('<span class="bell-count">1</span>', false);

        $this->post(route('admin.notifications.clear'))->assertRedirect()->assertSessionHas('status');

        $this->get(route('admin.dashboard'))->assertDontSee('class="bell-count"', false)->assertSee('All caught up');
        $this->assertSame('new', $old->fresh()->status);

        // Something new arrives after clearing: the bell rings again.
        $this->travel(1)->minutes();
        ContactMessage::create(['name' => 'Meena Iyer', 'email' => 'meena@example.com', 'message' => 'Need a quote', 'status' => 'new']);
        $this->get(route('admin.dashboard'))->assertSee('<span class="bell-count">1</span>', false);
    }

    public function test_qa_audit_fixes(): void
    {
        // P02: the tap-to-call link drops the bracketed vanity part.
        \App\Models\CompanySetting::current()->update(['phone' => '1800-123-5376 (2854-ATLI)']);
        $this->get(route('home'))->assertSee('href="tel:18001235376"', false)->assertDontSee('tel:180012353762854', false);

        // P06: unique page titles.
        $this->get(route('contact'))->assertSee('<title>Contact Us |', false);
        $this->get(route('request-quote'))->assertSee('<title>Request a Quote |', false);
        $this->get(route('become-a-partner'))->assertSee('<title>Become a Partner |', false);

        // P03: the purchase date cannot be after today in the browser either.
        $this->get(route('warranty'))->assertSee('max="'.now()->toDateString().'"', false);

        // Partner website: a bare domain is stored as an https:// URL.
        \App\Models\Region::create(['name' => 'South India', 'sort_order' => 1, 'is_active' => true]);
        $this->post(route('become-a-partner.store'), [
            'first_name' => 'Asha', 'last_name' => 'Nair', 'business_email' => 'asha@example.com', 'phone' => '+91 98765 43210',
            'company_name' => 'Nair Systems', 'website' => 'nairsystems.in', 'region' => 'South India', 'partner_type' => 'Reseller',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('partner_applications', ['website' => 'https://nairsystems.in']);

        $this->actingAs($this->admin);

        // A01: the Featured shortcut lists only featured products.
        $category = \App\Models\Category::create(['name' => 'Cameras', 'slug' => 'cameras', 'sort_order' => 1]);
        \App\Models\Product::create(['category_id' => $category->id, 'name' => 'Star Cam', 'slug' => 'star-cam', 'price' => 1, 'sort_order' => 1, 'is_active' => true, 'is_featured' => true]);
        \App\Models\Product::create(['category_id' => $category->id, 'name' => 'Plain Cam', 'slug' => 'plain-cam', 'price' => 1, 'sort_order' => 2, 'is_active' => true]);
        $this->get(route('admin.dashboard'))->assertSee(route('admin.products.index', ['status' => 'featured']), false);
        $this->get(route('admin.products.index', ['status' => 'featured']))->assertSee('Star Cam')->assertDontSee('Plain Cam')->assertSee('Clear filters');

        // A02: Back from an inbox record returns to the filtered list.
        $message = ContactMessage::create(['name' => 'Ravi Kumar', 'email' => 'ravi@example.com', 'message' => 'Hello there', 'status' => 'new']);
        $this->get(route('admin.contact-messages.index', ['status' => 'new', 'search' => 'Ravi']))->assertOk();
        $this->get(route('admin.contact-messages.show', $message))
            ->assertSee(e(route('admin.contact-messages.index').'?search=Ravi&status=new'), false);

        // A03: list search boxes have a label.
        $this->get(route('admin.products.index'))->assertSee('<label for="search-search-products" class="sr-only">', false);
    }

    public function test_success_message_is_shown_as_a_popup(): void
    {
        $this->followingRedirects()
            ->post(route('contact.store'), ['first_name' => 'Pandi', 'last_name' => 'Kumar', 'email' => 'pandi@example.com', 'phone' => '+91 98765 43210', 'message' => 'Please call me back.'])
            ->assertOk()
            ->assertSee('data-toast', false)
            ->assertSee('data-toast-close', false)
            ->assertSee('Thanks Pandi');
    }

    public function test_public_forms_reject_invalid_input(): void
    {
        // Bad name characters, bad email, message too short.
        // Bad name characters, name over 40 characters, bad email, bad mobile, message too short.
        $this->post(route('contact.store'), ['first_name' => 'R@vi 123', 'last_name' => str_repeat('a', 41), 'email' => 'ravi@example', 'phone' => '98765', 'message' => 'Hi'])
            ->assertSessionHasErrors(['first_name', 'last_name', 'email', 'phone', 'message']);
        $this->post(route('contact.store'), ['first_name' => 'Ravi', 'last_name' => 'Kumar', 'email' => 'ravi..k@example.com', 'phone' => '+91 98765 43210', 'message' => 'Hello there, need a camera'])
            ->assertSessionHasErrors('email');

        // Spam bots fill the hidden honeypot field.
        $this->post(route('contact.store'), ['first_name' => 'Ravi', 'last_name' => 'Kumar', 'email' => 'ravi@example.com', 'phone' => '+91 98765 43210', 'message' => 'Hello there, need a camera', 'hp_website' => 'http://spam.example'])
            ->assertSessionHasErrors('hp_website');

        // Phone with too few digits, unknown camera model, future purchase date, bad serial.
        $this->post(route('warranty.store'), [
            'first_name' => 'Kumar', 'last_name' => 'Raj', 'email' => 'kumar@example.com', 'phone' => '12345', 'model' => 'Not a camera',
            'serial_number' => 'SN 001 !!', 'purchase_date' => now()->addDay()->toDateString(), 'purchased_from' => 'ATLI India',
        ])->assertSessionHasErrors(['phone', 'model', 'serial_number', 'purchase_date']);

        // Quote: quantity out of range, invalid postal code, city with digits.
        $this->post(route('request-quote.store'), [
            'first_name' => 'Arjun', 'last_name' => 'Mehta', 'business_email' => 'arjun@example.com', 'company_name' => 'Prestige',
            'quantity' => 0, 'country' => 'India', 'city' => 'B3ngaluru', 'postal_code' => '#', 'requirements' => 'A 32-floor tower project.',
        ])->assertSessionHasErrors(['quantity', 'city', 'postal_code', 'phone']);

        $this->assertDatabaseCount('contact_messages', 0);
        $this->assertDatabaseCount('warranty_registrations', 0);
        $this->assertDatabaseCount('quote_requests', 0);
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
            'name' => 'New Admin', 'email' => 'new@example.com', 'password' => 'Secret#123', 'password_confirmation' => 'Secret#123', 'role' => 'central_admin',
        ])->assertRedirect(route('admin.users.index'));
        $other = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('Secret#123', $other->password));

        // Blank password on update keeps the old one.
        $this->put(route('admin.users.update', $other), ['name' => 'Renamed', 'email' => 'new@example.com', 'password' => '', 'password_confirmation' => '', 'role' => 'internal_sales'])
            ->assertRedirect();
        $this->assertTrue(Hash::check('Secret#123', $other->fresh()->password));
        $this->assertTrue($other->fresh()->hasRole('internal_sales'));

        // An internal sales user cannot reach the site admin pages.
        $this->actingAs($other->fresh())->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->admin);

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

        $this->put(route('admin.profile.password'), ['current_password' => 'wrong', 'password' => 'NewPass#123', 'password_confirmation' => 'NewPass#123'])
            ->assertSessionHasErrors('current_password');

        $this->put(route('admin.profile.password'), ['current_password' => 'password', 'password' => 'NewPass#123', 'password_confirmation' => 'NewPass#123'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('NewPass#123', $this->admin->fresh()->password));
    }
}
