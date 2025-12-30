<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zatca_invoices', function (Blueprint $table) {
            $table->id();
            $table->integer('invoice_id');
            $table->string('invoice_type')->default('invoice'); // invoice, purchase
            $table->integer('workspace_id')->nullable();
            $table->integer('created_by')->nullable();
            
            // ZATCA Invoice Details
            $table->string('uuid')->unique();
            $table->integer('invoice_counter');
            $table->string('invoice_type_code', 10)->default('388'); // 388=Tax Invoice, 381=Credit Note, 383=Debit Note
            $table->string('invoice_subtype', 10)->default('0100000'); // B2B, B2C, etc.
            
            // Hashing & Signing
            $table->text('invoice_hash')->nullable();
            $table->text('previous_invoice_hash')->nullable();
            $table->text('signed_xml')->nullable();
            $table->text('qr_code')->nullable();
            
            // ZATCA Response
            $table->string('status')->default('pending'); // pending, submitted, cleared, reported, rejected, error
            $table->string('clearance_status')->nullable();
            $table->string('reporting_status')->nullable();
            $table->text('zatca_response')->nullable();
            $table->text('validation_results')->nullable();
            $table->text('warning_messages')->nullable();
            $table->text('error_messages')->nullable();
            
            // Submission Details
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('cleared_at')->nullable();
            $table->integer('retry_count')->default(0);
            
            $table->timestamps();
            
            $table->index(['invoice_id', 'invoice_type']);
            $table->index(['workspace_id', 'status']);
            $table->index('uuid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zatca_invoices');
    }
};
