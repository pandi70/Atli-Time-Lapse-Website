<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customer master (FR-3), leads (FR-1/2), activities (FR-7.4) and the email hub (FR-7).
 * Every transactional table carries the Phase 2 ownership columns from SRS §2.1.
 */
return new class extends Migration
{
    private function ownership(Blueprint $table): void
    {
        $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
        $table->foreignId('distributor_id')->nullable()->constrained()->nullOnDelete();
        $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        $table->foreignId('territory_state_id')->nullable()->constrained('states')->nullOnDelete();
    }

    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('normalized_name', 150)->index();
            $table->string('gstin', 15)->nullable()->unique();
            $table->text('billing_address')->nullable();
            $table->text('shipping_address')->nullable();
            $table->foreignId('state_id')->nullable()->constrained()->nullOnDelete();
            $table->string('city', 120)->nullable();
            $table->char('pincode', 6)->nullable();
            $table->string('industry', 100)->nullable();
            $table->string('status', 20)->default('unverified')->index(); // unverified | verified | active_customer | inactive
            $table->boolean('possible_duplicate')->default(false);
            $table->foreignId('merged_into_id')->nullable()->constrained('accounts')->nullOnDelete();
            // Phase 2 commercial profile
            $table->decimal('credit_limit', 14, 2)->nullable();
            $table->string('payment_terms', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->char('mobile', 10)->nullable()->index();
            $table->string('email', 150)->nullable()->index();
            $table->string('designation', 100)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->string('lead_source', 30)->index();
            $table->string('stage', 30)->default('new_rfq')->index();
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            // As submitted (the account/contact may later be edited or merged)
            $table->string('contact_name', 120);
            $table->char('mobile', 10)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('designation', 100)->nullable();
            $table->string('company_name', 150)->nullable();
            $table->string('gstin', 15)->nullable();
            $table->char('pincode', 6)->nullable()->index();
            $table->string('city', 120)->nullable();
            $table->foreignId('state_id')->nullable()->constrained()->nullOnDelete();
            $table->text('project_notes')->nullable();
            $table->json('tracking')->nullable();
            $table->decimal('estimated_value', 14, 2)->default(0);
            $table->boolean('is_incomplete')->default(false);
            $table->boolean('possible_duplicate')->default(false);
            $table->string('idempotency_key', 64)->nullable()->index();
            $table->foreignId('quote_request_id')->nullable()->constrained()->nullOnDelete();
            $this->ownership($table);
            // SLA engine (FR-5)
            $table->string('sla_kind', 20)->nullable();
            $table->timestamp('sla_started_at')->nullable();
            $table->timestamp('sla_paused_at')->nullable();
            $table->unsignedInteger('sla_paused_minutes')->default(0);
            $table->timestamp('first_response_at')->nullable();
            // Follow-ups
            $table->timestamp('next_follow_up_at')->nullable()->index();
            $table->date('re_engagement_date')->nullable();
            $table->date('po_follow_up_date')->nullable();
            $table->timestamp('stage_changed_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamp('unread_reply_at')->nullable();
            $table->timestamp('email_failed_at')->nullable();
            $table->string('email_failed_reason', 500)->nullable();
            // Closure
            $table->string('loss_reason', 60)->nullable();
            $table->text('loss_remarks')->nullable();
            $table->timestamp('won_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedInteger('lock_version')->default(0);
            $table->timestamps();
        });

        Schema::create('lead_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sku_code', 40);
            $table->unsignedInteger('quantity')->default(1);
            $table->boolean('needs_solar')->default(false);
            $table->timestamps();
        });

        Schema::create('lead_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30)->index(); // call | whatsapp | meeting | note | info_requested | stage_change | email_out | email_in | system
            $table->string('outcome', 150)->nullable();
            $table->text('body')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamp('next_follow_up_at')->nullable();
            $table->json('meta')->nullable();
            $this->ownership($table);
            $table->timestamps();
        });

        Schema::create('lead_emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete(); // NULL + inbound = Unmatched queue
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('direction', 3); // out | in
            $table->string('kind', 30)->default('message'); // message | quote | acknowledgement | internal_alert | distributor_alert | order_confirmation | auto_reply | bounce
            $table->string('message_id', 250)->nullable()->index();
            $table->string('in_reply_to', 250)->nullable();
            $table->text('references')->nullable();
            $table->string('from_email', 150)->nullable();
            $table->string('from_name', 150)->nullable();
            $table->json('to')->nullable();
            $table->json('cc')->nullable();
            $table->json('bcc')->nullable();
            $table->string('subject', 300)->nullable();
            $table->longText('body_html')->nullable();
            $table->longText('body_text')->nullable();
            $table->json('attachments')->nullable();
            $table->string('status', 20)->default('queued')->index(); // queued | sent | failed | bounced | received | auto_reply | dismissed
            $table->string('error', 500)->nullable();
            $table->string('matched_by', 20)->nullable(); // header | token | subject | manual
            $table->boolean('is_read')->default(false);
            $table->foreignId('quote_id')->nullable(); // FK added with the quotes table
            $this->ownership($table);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_emails');
        Schema::dropIfExists('lead_activities');
        Schema::dropIfExists('lead_items');
        Schema::dropIfExists('leads');
        Schema::dropIfExists('contacts');
        Schema::dropIfExists('accounts');
    }
};
