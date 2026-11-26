<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collection_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_no', 40)->unique();
            $table->foreignId('case_id')->constrained('collection_cases')->restrictOnDelete();
            $table->foreignId('collected_by')->nullable()->constrained('employees')->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('mode', 20)->default('cash');                 // cash, upi, cheque, neft
            $table->string('reference_no', 80)->nullable();
            $table->date('collected_on');
            $table->string('status', 20)->default('pending')->index();   // pending, verified, rejected
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('remarks', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('collected_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_receipts');
    }
};
