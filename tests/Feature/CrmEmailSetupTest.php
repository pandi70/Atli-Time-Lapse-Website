<?php

namespace Tests\Feature;

use App\Mail\CrmMail;
use App\Models\AuditLog;
use App\Models\CompanySetting;
use App\Models\CrmSetting;
use App\Models\LeadEmail;
use App\Models\User;
use App\Services\Crm\CrmMailer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Per-user email identity on the shared CRM mailbox, and the inbound mailbox for two-way sync. */
class CrmEmailSetupTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        CrmSetting::flush(); // the settings row is cached statically between requests
        Mail::fake();
        config(['mail.from.address' => 'quotes@atli.example', 'mail.from.name' => 'ATLI India', 'crm.imap.host' => null]);
        CompanySetting::current()->update(['company_name' => 'ATLI India', 'phone' => '1800-123-5376']);

        $this->admin = User::factory()->create(['name' => 'Arun Kumar']);
        $this->admin->assignRole('central_admin');
    }

    public function test_each_user_sets_their_sender_name_signature_and_copy_in_my_profile(): void
    {
        $sales = User::factory()->create(['name' => 'Priya Raman', 'email' => 'priya@atli.example']);
        $sales->assignRole('internal_sales');

        // Defaults before anything is saved.
        $this->assertSame('Priya Raman – ATLI India', $sales->emailSenderName());
        $this->assertSame("Priya Raman\nATLI India\n1800-123-5376", $sales->emailSignature());
        $this->actingAs($sales)->get(route('admin.profile.edit'))->assertOk()->assertSee('Email identity')->assertSee('Priya Raman – ATLI India');

        $this->actingAs($sales)->put(route('admin.profile.email'), ['email_sender_name' => 'Priya <x@evil.test>'])
            ->assertSessionHasErrors('email_sender_name');

        $this->actingAs($sales)->put(route('admin.profile.email'), [
            'email_sender_name' => 'Priya Raman | ATLI Sales',
            'email_signature' => "Priya Raman\nSales Manager, South\n+91 98400 12345",
            'email_copy_me' => '1',
        ])->assertSessionHasNoErrors();

        $sales->refresh();
        $this->assertSame('Priya Raman | ATLI Sales', $sales->emailSenderName());
        $this->assertTrue($sales->email_copy_me);
        $this->assertStringContainsString('Sales Manager, South', $sales->emailSignature());
    }

    public function test_crm_email_goes_out_from_the_shared_mailbox_under_the_senders_name_with_a_copy(): void
    {
        $sales = User::factory()->create(['name' => 'Priya Raman', 'email' => 'priya@atli.example',
            'email_sender_name' => 'Priya Raman | ATLI Sales', 'email_copy_me' => true]);
        $this->actingAs($sales);

        $email = app(CrmMailer::class)->send(null, 'message', ['buyer@example.com'], 'Your enquiry', '<p>Hello</p>');

        $this->assertSame('Priya Raman | ATLI Sales', $email->from_name);
        $this->assertContains('priya@atli.example', $email->bcc);
        Mail::assertQueued(CrmMail::class, function (CrmMail $mail) {
            $from = $mail->envelope()->from;

            return $from->address === 'quotes@atli.example' && $from->name === 'Priya Raman | ATLI Sales'
                && $mail->hasTo('buyer@example.com') && $mail->hasBcc('priya@atli.example');
        });

        // System emails (no signed-in user) keep the company name and never copy anyone.
        auth()->logout();
        $system = app(CrmMailer::class)->send(null, 'acknowledgement', ['buyer@example.com'], 'We received your enquiry', '<p>Thanks</p>');
        $this->assertSame('ATLI India', $system->from_name);
        $this->assertNull($system->bcc);
    }

    public function test_inbound_mailbox_is_set_from_email_configuration_with_an_encrypted_password(): void
    {
        $this->actingAs($this->admin)->get(route('admin.email-settings.edit'))->assertOk()
            ->assertSee('Inbound email: two-way sync')->assertSee('Off');

        // Turning sync on needs a password.
        $this->actingAs($this->admin)->put(route('admin.email-settings.inbound'), [
            'imap_host' => 'imap.example.com', 'imap_port' => 993, 'imap_encryption' => 'ssl',
            'imap_username' => 'quotes@atli.example', 'imap_enabled' => '1',
        ])->assertSessionHasErrors('imap_password');

        $this->actingAs($this->admin)->put(route('admin.email-settings.inbound'), [
            'imap_host' => 'imap.example.com', 'imap_port' => 993, 'imap_encryption' => 'ssl',
            'imap_username' => 'quotes@atli.example', 'imap_password' => 'S3cret-app-pass', 'imap_folder' => '', 'imap_enabled' => '1',
        ])->assertSessionHasNoErrors();

        $crm = CrmSetting::current();
        $this->assertSame('S3cret-app-pass', $crm->imap_password);
        $this->assertStringNotContainsString('S3cret-app-pass', (string) DB::table('crm_settings')->value('imap_password'));
        $this->assertFalse(AuditLog::where('new_values', 'like', '%S3cret%')->exists(), 'The mailbox password never reaches the audit log.');
        $this->assertSame(['host' => 'imap.example.com', 'port' => 993, 'encryption' => 'ssl', 'username' => 'quotes@atli.example',
            'password' => 'S3cret-app-pass', 'folder' => 'INBOX', 'source' => 'settings'], $crm->inboundMailbox());

        // Saving again with a blank password keeps it; unticking pauses sync even if .env has a mailbox.
        config(['crm.imap.host' => 'imap.env.example']);
        $this->actingAs($this->admin)->put(route('admin.email-settings.inbound'), [
            'imap_host' => 'imap.example.com', 'imap_port' => 993, 'imap_username' => 'quotes@atli.example', 'imap_password' => '',
        ])->assertSessionHasNoErrors();
        $this->assertSame('S3cret-app-pass', CrmSetting::current()->imap_password);
        $this->assertNull(CrmSetting::current()->inboundMailbox());
        $this->actingAs($this->admin)->get(route('admin.email-settings.edit'))->assertSee('Paused');
    }

    public function test_test_connection_and_fetch_report_problems_instead_of_failing(): void
    {
        $this->actingAs($this->admin)->post(route('admin.email-settings.inbound.test'))->assertSessionHas('error', 'Save the mailbox details first.');
        $this->actingAs($this->admin)->post(route('admin.email-settings.inbound.fetch'))->assertSessionHas('error');
        $this->artisan('crm:fetch-mail')->expectsOutputToContain('not set up')->assertSuccessful();

        // Nothing listens on port 1: the connection is refused and the page says so.
        CrmSetting::current()->update(['imap_enabled' => true, 'imap_host' => '127.0.0.1', 'imap_port' => 1, 'imap_encryption' => '',
            'imap_username' => 'quotes@atli.example', 'imap_password' => 'x']);
        $this->actingAs($this->admin)->post(route('admin.email-settings.inbound.test'))
            ->assertSessionHas('error', fn ($m) => str_starts_with($m, 'Could not connect to the mailbox'));

        $this->actingAs($this->admin)->post(route('admin.email-settings.inbound.fetch'))->assertSessionHas('error');
        $crm = CrmSetting::current();
        $this->assertSame('error', $crm->imap_last_status);
        $this->assertNotNull($crm->imap_last_run_at);
        $this->actingAs($this->admin)->get(route('admin.email-settings.edit'))->assertSee('Could not read the mailbox');

        $this->artisan('crm:fetch-mail')->assertFailed();
        $this->assertSame(0, LeadEmail::count());
    }

    public function test_only_site_admins_can_change_the_inbound_mailbox(): void
    {
        $sales = User::factory()->create();
        $sales->assignRole('internal_sales');

        $this->actingAs($sales)->put(route('admin.email-settings.inbound'), ['imap_host' => 'evil.example.com'])->assertForbidden();
        $this->actingAs($sales)->post(route('admin.email-settings.inbound.fetch'))->assertForbidden();
        $this->assertNull(CrmSetting::current()->imap_host);
    }
}
