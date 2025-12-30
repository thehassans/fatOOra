<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zatca_settings', function (Blueprint $table) {
            $table->id();
            $table->integer('workspace_id')->nullable();
            $table->integer('created_by')->nullable();
            
            // Business Information
            $table->string('seller_name')->nullable();
            $table->string('vat_registration_number', 15)->nullable();
            $table->string('building_number', 10)->nullable();
            $table->string('street_name')->nullable();
            $table->string('district')->nullable();
            $table->string('city')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('country_code', 2)->default('SA');
            $table->string('additional_street_address')->nullable();
            
            // ZATCA API Credentials
            $table->string('api_mode')->default('sandbox'); // sandbox, simulation, production
            $table->text('certificate')->nullable();
            $table->text('private_key')->nullable();
            $table->string('secret_key')->nullable();
            $table->string('compliance_request_id')->nullable();
            $table->string('security_token')->nullable();
            $table->text('production_csid')->nullable();
            $table->text('production_secret')->nullable();
            
            // Device Information
            $table->string('device_serial_number')->nullable();
            $table->string('egs_unit_serial_number')->nullable();
            
            // Invoice Counter
            $table->integer('invoice_counter')->default(1);
            $table->string('previous_invoice_hash')->nullable();
            
            // Status
            $table->boolean('is_enabled')->default(false);
            $table->boolean('auto_submit')->default(false);
            
            $table->timestamps();
            
            $table->index(['workspace_id', 'created_by']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zatca_settings');
    }
};
