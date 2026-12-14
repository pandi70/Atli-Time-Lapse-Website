<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2 ERP (SRS §5.3–5.6): sales orders, proforma & GST tax invoices, credit/debit notes,
 * payments, multi-location stock, dispatch with serial binding, warranty registry, RMA log
 * and accounting export batches.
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

    private function buyer(Blueprint $table): void
    {
        $table->string('buyer_name', 150);
        $table->string('buyer_gstin', 15)->nullable();
        $table->text('billing_address')->nullable();
        $table->foreignId('billing_state_id')->nullable()->constrained('states')->nullOnDelete();
        $table->text('shipping_address')->nullable();
        $table->foreignId('shipping_state_id')->nullable()->constrained('states')->nullOnDelete();
        $table->foreignId('seller_state_id')->nullable()->constrained('states')->nullOnDelete();
        $table->string('tax_type', 10)->default('intra'); // intra (CGST+SGST) | inter (IGST)
    }

    private function totals(Blueprint $table): void
    {
        $table->decimal('taxable_total', 14, 2)->default(0);
        $table->decimal('cgst_total', 14, 2)->default(0);
        $table->decimal('sgst_total', 14, 2)->default(0);
        $table->decimal('igst_total', 14, 2)->default(0);
        $table->decimal('round_off', 8, 2)->default(0);
        $table->decimal('grand_total', 14, 2)->default(0);
    }

    private function taxLine(Blueprint $table): void
    {
        $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
        $table->string('sku_code', 50)->nullable();
        $table->string('name', 200);
        $table->string('description', 500)->nullable();
        $table->string('hsn_sac', 10)->nullable();
        $table->unsignedInteger('quantity');
        $table->decimal('unit_price', 14, 2); // net unit price (after quote discounts)
        $table->decimal('gst_rate', 5, 2)->default(18);
        $table->decimal('taxable_value', 14, 2)->default(0);
        $table->decimal('cgst', 14, 2)->default(0);
        $table->decimal('sgst', 14, 2)->default(0);
        $table->decimal('igst', 14, 2)->default(0);
        $table->decimal('line_total', 14, 2)->default(0);
    }

    public function up(): void
    {
        Schema::table('number_sequences', fn (Blueprint $table) => $table->string('prefix', 30)->change());

        Schema::table('accounts', function (Blueprint $table) {
            $table->unsignedSmallInteger('payment_terms_days')->nullable()->after('payment_terms');
            $table->foreignId('shipping_state_id')->nullable()->after('shipping_address')->constrained('states')->nullOnDelete();
            $table->timestamp('last_exported_at')->nullable();
        });

        // ------------------------------------------------------------------ Stock locations
        Schema::create('stock_locations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 150);
            $table->string('type', 20)->default('warehouse'); // warehouse | distributor
            $table->foreignId('distributor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('state_id')->nullable()->constrained()->nullOnDelete();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // ------------------------------------------------------------------ Sales orders (FR-2P-3.1)
        Schema::create('sales_orders', function (Blueprint $table) {
            $table->id();
            $table->string('so_number', 30)->unique();
            $table->foreignId('lead_id')->constrained()->restrictOnDelete();
            $table->foreignId('purchase_order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('quote_id')->constrained()->restrictOnDelete();
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $table->date('order_date');
            $table->string('status', 20)->default('open')->index(); // open | partial | fulfilled | cancelled
            $this->buyer($table);
            $table->text('delivery_terms')->nullable();
            $table->string('payment_terms', 200)->nullable();
            $this->totals($table);
            $table->json('snapshot')->nullable();
            $table->text('cancel_reason')->nullable();
            $this->ownership($table);
            $table->timestamps();
        });

        Schema::create('sales_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_order_id')->constrained()->cascadeOnDelete();
            $this->taxLine($table);
            $table->boolean('requires_serial')->default(false);
            $table->unsignedSmallInteger('warranty_months')->default(12);
            $table->unsignedInteger('dispatched_qty')->default(0);
            $table->unsignedInteger('invoiced_qty')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // ------------------------------------------------------------------ Proforma invoices (FR-2P-3.2)
        Schema::create('proforma_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('pi_number', 30)->unique();
            $table->foreignId('lead_id')->constrained()->restrictOnDelete();
            $table->foreignId('sales_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('quote_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $table->date('issue_date');
            $table->date('valid_until')->nullable();
            $table->string('status', 20)->default('issued'); // issued | cancelled
            $table->decimal('advance_percent', 5, 2)->nullable();
            $table->decimal('amount_requested', 14, 2)->nullable();
            $this->totals($table);
            $table->json('snapshot');
            $table->string('pdf_path')->nullable();
            $this->ownership($table);
            $table->timestamps();
        });

        // ------------------------------------------------------------------ Dispatch (FR-2P-5.2)
        Schema::create('dispatches', function (Blueprint $table) {
            $table->id();
            $table->string('challan_number', 30)->unique();
            $table->foreignId('sales_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('stock_location_id')->constrained()->restrictOnDelete();
            $table->date('dispatch_date');
            $table->string('courier_name', 120)->nullable();
            $table->string('awb_number', 80)->nullable();
            $table->text('shipping_address')->nullable();
            $table->text('notes')->nullable();
            $table->json('snapshot')->nullable();
            $this->ownership($table);
            $table->timestamps();
        });

        Schema::create('dispatch_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispatch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sales_order_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('invoiced_qty')->default(0);
            $table->timestamps();
        });

        // ------------------------------------------------------------------ Tax invoices (FR-2P-3.3)
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 30)->nullable()->unique(); // assigned only on finalise (gap-free)
            $table->foreignId('sales_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('dispatch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lead_id')->constrained()->restrictOnDelete();
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('draft')->index(); // draft | finalized
            $table->string('payment_status', 20)->default('unpaid')->index(); // unpaid | partially_paid | paid | overdue
            $table->date('invoice_date');
            $table->date('due_date')->nullable();
            $this->buyer($table);
            $table->boolean('reverse_charge')->default(false);
            $table->string('irn', 70)->nullable();
            $table->string('ack_number', 30)->nullable();
            $table->dateTime('ack_date')->nullable();
            $table->string('eway_bill_number', 20)->nullable();
            $this->totals($table);
            $table->decimal('amount_paid', 14, 2)->default(0);
            $table->decimal('credit_total', 14, 2)->default(0); // net of credit (−) and debit (+) notes
            $table->decimal('balance_due', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->json('snapshot')->nullable();
            $table->string('pdf_path')->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_exported_at')->nullable();
            $table->unsignedInteger('lock_version')->default(1);
            $this->ownership($table);
            $table->timestamps();
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sales_order_item_id')->nullable()->constrained()->nullOnDelete();
            $this->taxLine($table);
            $table->json('serials')->nullable();
            $table->timestamps();
        });

        // ------------------------------------------------------------------ Credit / debit notes
        Schema::create('credit_notes', function (Blueprint $table) {
            $table->id();
            $table->string('note_number', 30)->nullable()->unique();
            $table->string('type', 10)->default('credit'); // credit | debit
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $table->date('note_date');
            $table->string('reason', 300);
            $table->boolean('restock')->default(false);
            $table->string('status', 20)->default('draft'); // draft | finalized
            $this->totals($table);
            $table->json('snapshot')->nullable();
            $table->string('pdf_path')->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_exported_at')->nullable();
            $this->ownership($table);
            $table->timestamps();
        });

        Schema::create('credit_note_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('credit_note_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_item_id')->nullable()->constrained()->nullOnDelete();
            $this->taxLine($table);
            $table->timestamps();
        });

        // ------------------------------------------------------------------ Payments (FR-2P-4.1)
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 30)->unique();
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sales_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('proforma_invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 20); // advance | milestone | final | tds
            $table->decimal('amount', 14, 2);
            $table->date('payment_date');
            $table->string('mode', 20);
            $table->string('reference', 80)->nullable(); // UTR / cheque no.
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name', 200)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('last_exported_at')->nullable();
            $this->ownership($table);
            $table->timestamps();
        });

        // ------------------------------------------------------------------ Stock (FR-2P-5.1)
        Schema::create('stock_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stock_location_id')->constrained()->cascadeOnDelete();
            $table->integer('quantity')->default(0);
            $table->timestamps();
            $table->unique(['product_id', 'stock_location_id']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->index(); // in | transfer | dispatch | adjustment | return
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('from_location_id')->nullable()->constrained('stock_locations')->nullOnDelete();
            $table->foreignId('to_location_id')->nullable()->constrained('stock_locations')->nullOnDelete();
            $table->integer('quantity');
            $table->string('reference', 120)->nullable();
            $table->foreignId('dispatch_id')->nullable()->constrained()->nullOnDelete();
            $table->json('serials')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('serial_numbers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('serial', 80)->unique();
            $table->string('status', 20)->default('in_stock')->index(); // in_stock | dispatched | returned | rma | scrapped
            $table->foreignId('stock_location_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sales_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('dispatch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->date('inward_date')->nullable();
            $table->string('inward_reference', 120)->nullable();
            $table->date('warranty_start')->nullable();
            $table->date('warranty_end')->nullable();
            $table->foreignId('distributor_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('rma_entries', function (Blueprint $table) {
            $table->id();
            $table->string('rma_number', 30)->unique();
            $table->foreignId('serial_number_id')->constrained()->restrictOnDelete();
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $table->date('received_date');
            $table->text('issue');
            $table->boolean('under_warranty')->default(true);
            $table->string('status', 20)->default('open'); // open | in_repair | repaired | replaced | rejected | closed
            $table->text('resolution')->nullable();
            $table->foreignId('replacement_serial_id')->nullable()->constrained('serial_numbers')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // ------------------------------------------------------------------ Accounting exports (FR-2P-6)
        Schema::create('export_batches', function (Blueprint $table) {
            $table->id();
            $table->string('target', 10); // tally | zoho
            $table->string('dataset', 30);
            $table->date('from_date');
            $table->date('to_date');
            $table->unsignedInteger('record_count')->default(0);
            $table->string('file_name', 150);
            $table->boolean('included_previously_exported')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['export_batches', 'rma_entries', 'serial_numbers', 'stock_movements', 'stock_levels', 'payments',
            'credit_note_items', 'credit_notes', 'invoice_items', 'invoices', 'dispatch_items', 'dispatches',
            'proforma_invoices', 'sales_order_items', 'sales_orders', 'stock_locations'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shipping_state_id');
            $table->dropColumn(['payment_terms_days', 'last_exported_at']);
        });
    }
};
