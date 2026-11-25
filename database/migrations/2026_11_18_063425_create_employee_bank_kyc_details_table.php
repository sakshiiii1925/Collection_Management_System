<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_bank_kyc_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('employee_id')
                ->unique()
                ->constrained('employees')
                ->cascadeOnDelete();

            // Bank Details - encrypted before saving
            $table->text('bank_name')->nullable();
            $table->text('account_holder_name')->nullable();
            $table->text('account_number')->nullable();
            $table->text('ifsc_code')->nullable();

            // KYC Details - encrypted before saving
            $table->text('aadhaar_number')->nullable();
            $table->text('pan_number')->nullable();
            $table->text('ration_card_number')->nullable();
            $table->text('voter_id')->nullable();
            $table->text('driving_license_number')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_bank_kyc_details');
    }
};
