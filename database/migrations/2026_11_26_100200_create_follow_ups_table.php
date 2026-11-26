<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('follow_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('case_id')->constrained('collection_cases')->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete(); // who has to do it
            $table->date('due_date');
            $table->string('mode', 20)->default('call');                 // call, visit, sms, whatsapp
            $table->string('status', 20)->default('pending');            // pending, completed, cancelled
            $table->string('outcome', 30)->nullable();                   // set on completion
            $table->text('remarks')->nullable();
            $table->date('promise_date')->nullable();
            $table->decimal('promise_amount', 14, 2)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'due_date']);
            $table->index('promise_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follow_ups');
    }
};
