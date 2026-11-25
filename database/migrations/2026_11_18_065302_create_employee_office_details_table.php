<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_office_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('employee_id')
                ->unique()
                ->constrained('employees')
                ->cascadeOnDelete();

            // Employment Details
            $table->string('employee_type', 50)->nullable();
            $table->decimal('salary', 12, 2)->nullable();
            $table->decimal('commission', 12, 2)->nullable();

            // Office Details
            $table->string('firm_name', 150)->nullable();
            $table->string('branch_name', 150)->nullable();
            $table->string('area_name', 150)->nullable();
            $table->string('department', 100)->nullable();
            $table->string('office_designation', 100)->nullable();

            // PF and ESIC
            $table->string('pf_number', 50)->nullable();
            $table->string('uan_number', 50)->nullable();
            $table->string('esic_number', 50)->nullable();

            // Insurance
            $table->string('insurance_policy_number', 100)->nullable();
            $table->date('insurance_start_date')->nullable();
            $table->date('insurance_expiry_date')->nullable();

            // Document Verification
            $table->string('document_status', 30)->default('pending');
            $table->foreignId('document_approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('document_approved_at')->nullable();

            // Resignation
            $table->date('resignation_date')->nullable();
            $table->text('resignation_reason')->nullable();

            // DRA Details
            $table->date('dra_registration_date')->nullable();
            $table->date('dra_training_date')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_office_details');
    }
};
