<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();

            // Employee Identification
            $table->string('employee_id', 50)->unique();
            $table->string('product')->nullable();
            $table->string('designation')->nullable();

            // Personal Information
            $table->string('title', 10)->nullable();
            $table->string('name_as_per_aadhaar', 150);
            $table->string('gender', 20)->nullable();
            $table->string('marital_status', 30)->nullable();
            $table->string('father_husband_name', 150)->nullable();

            $table->date('date_of_joining')->nullable();
            $table->date('date_of_birth')->nullable();

            $table->string('highest_education')->nullable();
            $table->string('blood_group', 10)->nullable();

            $table->decimal('height', 5, 2)->nullable();
            $table->decimal('weight', 5, 2)->nullable();

            $table->string('photo_path')->nullable();

            // Contact Information
            $table->string('email')->nullable();
            $table->string('primary_mobile', 20)->nullable();
            $table->string('secondary_mobile', 20)->nullable();

            // Employment Status
            $table->string('employee_status', 30)->default('active');

            $table->text('remarks')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('name_as_per_aadhaar');
            $table->index('primary_mobile');
            $table->index('employee_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
