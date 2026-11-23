<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_references', function (Blueprint $table) {
            $table->id();

            $table->foreignId('employee_id')
                ->constrained('employees')
                ->cascadeOnDelete();

            // Reference 1 or Reference 2
            $table->string('reference_type', 20);

            $table->string('reference_name', 150);
            $table->string('designation', 150)->nullable();
            $table->text('address')->nullable();
            $table->string('mobile', 20)->nullable();

            $table->timestamps();

            $table->unique(
                ['employee_id', 'reference_type'],
                'employee_reference_type_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_references');
    }
};
