<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-user email identity (sender name, signature, copy to self) on the shared CRM
 * mailbox, and the inbound IMAP mailbox for two-way sync managed from the admin panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email_sender_name', 100)->nullable()->after('email');
            $table->text('email_signature')->nullable()->after('email_sender_name');
            $table->boolean('email_copy_me')->default(false)->after('email_signature');
        });

        Schema::table('crm_settings', function (Blueprint $table) {
            $table->boolean('imap_enabled')->default(false);
            $table->string('imap_host')->nullable();
            $table->unsignedSmallInteger('imap_port')->nullable();
            $table->string('imap_encryption', 10)->nullable();
            $table->string('imap_username')->nullable();
            $table->text('imap_password')->nullable(); // encrypted cast
            $table->string('imap_folder', 100)->nullable();
            $table->timestamp('imap_last_run_at')->nullable();
            $table->string('imap_last_status', 10)->nullable(); // ok | error
            $table->string('imap_last_message', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['email_sender_name', 'email_signature', 'email_copy_me']);
        });

        Schema::table('crm_settings', function (Blueprint $table) {
            $table->dropColumn(['imap_enabled', 'imap_host', 'imap_port', 'imap_encryption', 'imap_username', 'imap_password',
                'imap_folder', 'imap_last_run_at', 'imap_last_status', 'imap_last_message']);
        });
    }
};
