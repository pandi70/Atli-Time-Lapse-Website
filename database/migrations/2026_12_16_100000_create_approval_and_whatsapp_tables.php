<?php

use App\Support\Crm\Rbac;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SRS §5.2 hard-gate approvals (who asked, and the email to auto-send on approval)
 * and §5.7 optional WhatsApp Business API module (message log + reminder stamps).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->foreignId('approval_requested_by')->nullable()->after('approval_remarks')->constrained('users')->nullOnDelete();
            $table->timestamp('approval_requested_at')->nullable()->after('approval_requested_by');
            $table->json('pending_email')->nullable()->after('approval_requested_at');
        });

        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->string('direction', 3); // in | out
            $table->string('wa_id', 20)->index(); // customer number, e.g. 919876543210
            $table->string('wamid', 191)->nullable()->unique();
            $table->string('kind', 20); // template | text | document | image | audio | video | other
            $table->string('template', 80)->nullable();
            $table->text('body')->nullable();
            $table->json('payload')->nullable();
            $table->string('media_name')->nullable();
            $table->string('media_path')->nullable();
            $table->string('status', 20)->default('queued'); // queued | sent | delivered | read | failed | received
            $table->text('error')->nullable();
            $table->string('context', 40)->nullable(); // rfq_ack | quote_pdf | po_reminder | payment_reminder | manual
            $table->nullableMorphs('related');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('distributor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('territory_state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->timestamps();
            $table->index(['lead_id', 'created_at']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->timestamp('last_reminder_at')->nullable()->after('last_exported_at');
        });
        Schema::table('leads', function (Blueprint $table) {
            $table->timestamp('last_whatsapp_in_at')->nullable();
            $table->date('po_reminder_sent_on')->nullable();
        });

        Rbac::sync();
    }

    public function down(): void
    {
        Schema::table('leads', fn (Blueprint $table) => $table->dropColumn(['last_whatsapp_in_at', 'po_reminder_sent_on']));
        Schema::table('invoices', fn (Blueprint $table) => $table->dropColumn('last_reminder_at'));
        Schema::dropIfExists('whatsapp_messages');
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approval_requested_by');
            $table->dropColumn(['approval_requested_at', 'pending_email']);
        });
    }
};
