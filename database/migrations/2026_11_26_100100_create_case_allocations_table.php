<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('case_id')->constrained('collection_cases')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->string('role_type', 10);                 // FOS or TCO
            $table->foreignId('allocated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('allocated_at')->useCurrent();
            $table->timestamp('released_at')->nullable();
            $table->string('remarks', 255)->nullable();
            $table->timestamps();

            $table->index(['case_id', 'role_type', 'released_at']);
            $table->index(['employee_id', 'released_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_allocations');
    }
};
