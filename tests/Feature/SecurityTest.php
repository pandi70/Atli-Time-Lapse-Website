<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Backup\DatabaseBackup;
use App\Support\Security\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_totp_matches_the_rfc_6238_reference_vector(): void
    {
        $secret = Totp::base32Encode('12345678901234567890');
        $this->assertSame('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', $secret);
        $this->assertSame('287082', Totp::at($secret, 59));
        $this->assertSame('005924', Totp::at($secret, 1234567890));
        $this->assertNotNull(Totp::verify($secret, '287082', 1, 59 + 30), 'one step of drift is allowed');
        $this->assertNull(Totp::verify($secret, '287082', 1, 59 + 90));
        $this->assertSame(32, strlen(Totp::generateSecret()));
    }

    public function test_inactive_users_cannot_sign_in_and_are_signed_out(): void
    {
        $user = User::factory()->create(['password' => 'Secret#123', 'is_active' => false]);
        $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'Secret#123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $user->update(['is_active' => true]);
        $this->actingAs($user)->get(route('admin.profile.edit'))->assertOk();
        $user->update(['is_active' => false]);
        $this->actingAs($user)->get(route('admin.profile.edit'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_idle_sessions_are_signed_out(): void
    {
        config(['crm.security.idle_minutes' => 30]);
        $user = User::factory()->create();

        $this->actingAs($user)->withSession(['last_activity_at' => now()->subMinutes(10)->timestamp])
            ->get(route('admin.profile.edit'))->assertOk();
        $this->actingAs($user)->withSession(['last_activity_at' => now()->subMinutes(31)->timestamp])
            ->get(route('admin.profile.edit'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_two_factor_setup_and_sign_in_challenge(): void
    {
        $user = User::factory()->create(['password' => 'Secret#123']);
        $user->assignRole('central_admin');

        // Set up: secret is created, then confirmed with a code; recovery codes are shown once.
        $this->actingAs($user)->post(route('admin.profile.two-factor.enable'))->assertRedirect();
        $secret = $user->fresh()->two_factor_secret;
        $this->assertFalse($user->fresh()->hasTwoFactor());
        $this->actingAs($user)->post(route('admin.profile.two-factor.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->actingAs($user)->post(route('admin.profile.two-factor.confirm'), ['code' => Totp::at($secret, time() - 30)])
            ->assertSessionHas('recovery_codes');
        $this->assertTrue($user->fresh()->hasTwoFactor());
        $this->assertNotSame($secret, $user->fresh()->getRawOriginal('two_factor_secret'), 'stored encrypted');
        $recovery = $user->fresh()->two_factor_recovery_codes[0];

        // Sign in: the password alone does not log in.
        $this->post(route('admin.logout'));
        $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'Secret#123'])
            ->assertRedirect(route('admin.two-factor.challenge'));
        $this->assertGuest();
        $this->get(route('admin.two-factor.challenge'))->assertOk()->assertSee('Two-factor sign-in');
        $this->post(route('admin.two-factor.verify'), ['code' => '111111'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->post(route('admin.two-factor.verify'), ['code' => Totp::at($secret)])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);

        // A recovery code works once.
        $this->post(route('admin.logout'));
        $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'Secret#123']);
        $this->post(route('admin.two-factor.verify'), ['code' => strtolower($recovery)])->assertRedirect(route('admin.dashboard'));
        $this->assertNotContains($recovery, $user->fresh()->two_factor_recovery_codes);

        // Turning it off needs the password.
        $this->actingAs($user)->delete(route('admin.profile.two-factor.disable'), ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->actingAs($user)->delete(route('admin.profile.two-factor.disable'), ['current_password' => 'Secret#123']);
        $this->assertFalse($user->fresh()->hasTwoFactor());
        $this->assertDatabaseHas('audit_logs', ['action' => 'security.2fa_enabled']);
    }

    public function test_the_challenge_cannot_be_reached_without_a_password_step(): void
    {
        $this->get(route('admin.two-factor.challenge'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.two-factor.verify'), ['code' => '123456'])->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_database_backup_is_encrypted_and_can_be_decrypted(): void
    {
        Storage::fake('local');
        config(['crm.backup.disk' => 'local', 'crm.backup.path' => 'backups', 'crm.backup.keep_days' => 14]);
        User::factory()->create(['email' => 'backup-probe@example.com']);
        Storage::disk('local')->put('backups/db-old.sql.gz.enc', 'x');
        touch(Storage::disk('local')->path('backups/db-old.sql.gz.enc'), now()->subDays(20)->getTimestamp());

        $this->artisan('crm:backup')->assertSuccessful();

        $files = Storage::disk('local')->files('backups');
        $this->assertCount(1, $files, 'the 20-day-old backup is pruned');
        $raw = Storage::disk('local')->get($files[0]);
        $this->assertStringStartsWith(DatabaseBackup::HEADER, $raw);
        $this->assertStringNotContainsString('backup-probe@example.com', $raw);

        $sql = sys_get_temp_dir().'/atli-restore-test.sql';
        app(DatabaseBackup::class)->decryptToSql(Storage::disk('local')->path($files[0]), $sql);
        $dump = file_get_contents($sql);
        @unlink($sql);
        $this->assertStringContainsString('CREATE TABLE', $dump);
        $this->assertStringContainsString('backup-probe@example.com', $dump);
    }

    public function test_invalid_utf8_input_is_a_validation_error_not_a_server_error(): void
    {
        // Public website form
        $this->post(route('request-quote.store'), ['first_name' => "Ravi \x96 Kumar"])
            ->assertSessionHasErrors('first_name');
        // The flashed "old input" must be clean UTF-8: sessions are JSON-serialised and would drop the error otherwise.
        $this->assertTrue(mb_check_encoding((string) session()->getOldInput('first_name'), 'UTF-8'));
        $this->assertNotFalse(json_encode(session()->all()));

        // Admin form, nested field
        $user = User::factory()->create();
        $this->actingAs($user)->put(route('admin.profile.update'), ['name' => 'Ok', 'meta' => ['note' => "bad \xC3\x28"]])
            ->assertSessionHasErrors('meta.note');

        // Valid UTF-8 (Tamil, ₹, en-dash) passes through untouched
        $this->actingAs($user)->put(route('admin.profile.update'), ['name' => 'Ravi Kumar', 'email' => $user->email, 'x' => 'சென்னை ₹5 – ok'])
            ->assertSessionDoesntHaveErrors('x');
    }
}
