<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SRS §2.1 foundation: states, pincodes, distributors & state mapping, settings,
 * holidays, FY sequences and the immutable audit log.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('states', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->char('gst_code', 2)->unique();
            $table->boolean('is_union_territory')->default(false);
            $table->timestamps();
        });

        Schema::create('pincodes', function (Blueprint $table) {
            $table->id();
            $table->char('pincode', 6)->index();
            $table->string('office_name', 120)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('district', 120)->nullable();
            $table->foreignId('state_id')->constrained()->cascadeOnDelete();
            $table->unique(['pincode', 'office_name']);
        });

        Schema::create('distributors', function (Blueprint $table) {
            $table->id();
            $table->string('company_name', 150);
            $table->string('legal_name', 150)->nullable();
            $table->string('gstin', 15)->nullable()->unique();
            $table->foreignId('billing_state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->string('contact_name', 120)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('status', 20)->default('active');
            $table->string('billing_mode', 20)->default('direct');
            $table->string('logo_path')->nullable();
            $table->text('bank_details')->nullable();
            $table->timestamps();
        });

        // 1 Distributor → N States, but each State has at most one ACTIVE distributor:
        // active_state_id mirrors state_id while active and is NULL otherwise, so a plain
        // unique index enforces the rule on both MySQL and SQLite.
        Schema::create('distributor_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distributor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('state_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('active_state_id')->nullable()->unique();
            $table->timestamps();
            $table->unique(['distributor_id', 'state_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('distributor_id')->nullable()->after('email')->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('distributor_id');
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name', 120);
            $table->timestamps();
        });

        // Gap-free FY-based counters: RFQ-2627-0001, QT-2627-0001, …
        Schema::create('number_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('prefix', 10);
            $table->string('fy', 4);
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['prefix', 'fy']);
        });

        Schema::create('crm_settings', function (Blueprint $table) {
            $table->id();
            // SLA (FR-5.1)
            $table->unsignedInteger('quote_sla_hours')->default(24);
            $table->string('sla_mode', 20)->default('business'); // business | calendar
            $table->json('work_days')->nullable();              // ISO weekday numbers 1 (Mon) … 7 (Sun)
            $table->string('work_start', 5)->default('09:30');
            $table->string('work_end', 5)->default('18:30');
            $table->unsignedTinyInteger('warning_pct')->default(75);
            $table->unsignedTinyInteger('breach_pct')->default(100);
            $table->unsignedInteger('follow_up_sla_hours')->default(72);
            $table->unsignedInteger('revision_sla_hours')->default(24);
            $table->unsignedInteger('approval_sla_hours')->default(24);
            $table->boolean('breach_digest_enabled')->default(true);
            // Seller identity printed on quotes
            $table->foreignId('seller_state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->string('seller_legal_name', 150)->nullable();
            $table->string('seller_gstin', 15)->nullable();
            $table->text('seller_address')->nullable();
            $table->text('bank_details')->nullable();
            $table->string('signatory_name', 120)->nullable();
            $table->string('signatory_designation', 120)->nullable();
            // Quotes
            $table->longText('standard_terms')->nullable();
            $table->char('standard_terms_hash', 64)->nullable();
            $table->unsignedSmallInteger('quote_validity_days')->default(15);
            $table->json('global_brochures')->nullable();
            // Email
            $table->string('internal_alert_emails', 500)->nullable(); // comma-separated
            $table->string('quotes_email', 150)->nullable();          // From / Reply-To (plus-addressed)
            $table->string('central_bcc_email', 150)->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 60)->index();
            $table->string('entity_type', 60)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('remarks', 1000)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('crm_settings');
        Schema::dropIfExists('number_sequences');
        Schema::dropIfExists('holidays');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('distributor_id');
            $table->dropColumn('is_active');
        });
        Schema::dropIfExists('distributor_states');
        Schema::dropIfExists('distributors');
        Schema::dropIfExists('pincodes');
        Schema::dropIfExists('states');
    }
};
