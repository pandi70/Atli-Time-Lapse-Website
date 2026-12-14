<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Product master pricing (FR-4), quotations (FR-6) and purchase orders (FR-9).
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
        Schema::table('products', function (Blueprint $table) {
            $table->string('crm_type', 20)->default('camera')->after('sku'); // camera | accessory | service
            $table->string('hsn_sac', 10)->nullable()->after('crm_type');
            $table->decimal('gst_rate', 5, 2)->default(18)->after('hsn_sac');
            $table->decimal('floor_price', 12, 2)->nullable()->after('sale_price');
            $table->string('quote_description', 500)->nullable()->after('short_description');
            $table->boolean('requires_serial')->default(false)->after('is_active');
            $table->unsignedSmallInteger('warranty_months')->default(12)->after('requires_serial');
        });

        Schema::table('product_documents', function (Blueprint $table) {
            // Datasheets flagged as pamphlets are auto-attached to quotes (FR-4.4).
            $table->boolean('is_pamphlet')->default(true)->after('file_path');
        });
        // Only PDFs are pamphlets; installers, manuals in ZIP etc. are never auto-attached.
        \Illuminate\Support\Facades\DB::table('product_documents')->whereRaw('LOWER(file_path) NOT LIKE ?', ['%.pdf'])->update(['is_pamphlet' => false]);

        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $table->string('quote_number', 20)->index(); // QT-2627-0001 (shared by all versions)
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('status', 20)->default('draft')->index(); // draft | sent | superseded | accepted
            $table->boolean('is_active')->default(false);
            $table->date('issue_date');
            $table->date('valid_until');
            // Buyer & place of supply
            $table->string('buyer_name', 150)->nullable();
            $table->string('buyer_gstin', 15)->nullable();
            $table->text('billing_address')->nullable();
            $table->foreignId('billing_state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->text('shipping_address')->nullable();
            $table->foreignId('shipping_state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->foreignId('seller_state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->string('tax_type', 10)->default('intra'); // intra (CGST+SGST) | inter (IGST)
            // Totals (always recomputed server-side)
            $table->string('discount_type', 10)->nullable(); // amount | percent
            $table->decimal('discount_value', 14, 2)->default(0);
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount_total', 14, 2)->default(0);
            $table->decimal('taxable_total', 14, 2)->default(0);
            $table->decimal('cgst_total', 14, 2)->default(0);
            $table->decimal('sgst_total', 14, 2)->default(0);
            $table->decimal('igst_total', 14, 2)->default(0);
            $table->decimal('round_off', 8, 2)->default(0);
            $table->decimal('grand_total', 14, 2)->default(0);
            // T&C & price governance (FR-6.3)
            $table->longText('terms')->nullable();
            $table->char('terms_hash', 64)->nullable();
            $table->boolean('is_non_standard_terms')->default(false);
            $table->boolean('is_below_floor_price')->default(false);
            $table->boolean('has_zero_price')->default(false);
            $table->json('terms_diff')->nullable();
            $table->string('deviation_confirmed_note', 500)->nullable();
            $table->string('approval_status', 20)->default('not_required'); // not_required | pending_approval | approved | rejected
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_remarks')->nullable();
            // Attachments & issuance
            $table->json('attachment_settings')->nullable(); // {excluded_document_ids:[], custom:[{name,path}]}
            $table->text('notes')->nullable();
            $table->json('snapshot')->nullable(); // immutable once sent (SRS §2.1 #5)
            $table->string('pdf_path')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $this->ownership($table);
            $table->unsignedInteger('lock_version')->default(0);
            $table->timestamps();
            $table->unique(['quote_number', 'version']);
        });

        Schema::create('quote_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('sku_code', 40)->nullable();
            $table->string('name', 150);
            $table->string('description', 500)->nullable();
            $table->string('hsn_sac', 10)->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('list_price', 12, 2)->nullable();
            $table->decimal('floor_price', 12, 2)->nullable();
            $table->string('discount_type', 10)->nullable(); // amount | percent
            $table->decimal('discount_value', 12, 2)->default(0);
            $table->decimal('net_unit_price', 12, 2)->default(0);
            $table->decimal('taxable_value', 14, 2)->default(0);
            $table->decimal('gst_rate', 5, 2)->default(18);
            $table->decimal('cgst', 14, 2)->default(0);
            $table->decimal('sgst', 14, 2)->default(0);
            $table->decimal('igst', 14, 2)->default(0);
            $table->decimal('line_total', 14, 2)->default(0);
            $table->boolean('is_below_floor')->default(false);
            $table->timestamps();
        });

        Schema::table('lead_emails', function (Blueprint $table) {
            $table->foreign('quote_id')->references('id')->on('quotes')->nullOnDelete();
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quote_id')->constrained()->restrictOnDelete();
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('po_number', 60);
            $table->date('po_date');
            $table->decimal('po_value', 14, 2);
            $table->decimal('quote_value', 14, 2);
            $table->decimal('variance', 14, 2)->default(0);
            $table->text('variance_note')->nullable();
            $table->string('file_path');
            $table->string('file_name', 200);
            $table->string('billing_gstin', 15)->nullable();
            $table->text('shipping_address')->nullable();
            $this->ownership($table);
            $table->timestamps();
            $table->unique(['account_id', 'po_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_orders');
        Schema::table('lead_emails', fn (Blueprint $table) => $table->dropForeign(['quote_id']));
        Schema::dropIfExists('quote_items');
        Schema::dropIfExists('quotes');
        Schema::table('product_documents', fn (Blueprint $table) => $table->dropColumn('is_pamphlet'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn([
            'crm_type', 'hsn_sac', 'gst_rate', 'floor_price', 'quote_description', 'requires_serial', 'warranty_months',
        ]));
    }
};
