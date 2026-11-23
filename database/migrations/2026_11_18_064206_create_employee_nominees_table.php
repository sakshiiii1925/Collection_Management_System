<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_nominees', function (Blueprint $table) {
            $table->id();

            $table->foreignId('employee_id')
                ->unique()
                ->constrained('employees')
                ->cascadeOnDelete();

            $table->string('nominee_name', 150);
            $table->string('relationship', 50)->nullable();
            $table->date('date_of_birth')->nullable();

            // Aadhaar encrypted through Laravel Model cast
            $table->text('aadhaar_number')->nullable();

            $table->string('occupation', 150)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_nominees');
    }
};
