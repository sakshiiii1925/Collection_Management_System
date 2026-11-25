<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_addresses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('employee_id')
                ->constrained('employees')
                ->cascadeOnDelete();

            $table->string('address_type', 20);
            // permanent or present

            $table->text('address_line')->nullable();
            $table->string('taluka', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('pin_code', 10)->nullable();

            $table->timestamps();

            $table->unique(
                ['employee_id', 'address_type'],
                'employee_address_type_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_addresses');
    }
};
