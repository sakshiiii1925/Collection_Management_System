<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collection_cases', function (Blueprint $table) {
            $table->id();
            $table->string('case_no', 40)->unique();
            $table->foreignId('agency_id')->nullable()->constrained('agencies')->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('finance_name', 150)->nullable();      // client / lender
            $table->string('product', 100)->nullable();
            $table->string('loan_account_no', 60)->nullable()->index();
            $table->string('customer_name', 150);
            $table->string('mobile', 15)->nullable();
            $table->string('alternate_mobile', 15)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('pincode', 10)->nullable();
            $table->decimal('outstanding_amount', 14, 2)->default(0);   // amount to recover
            $table->decimal('emi_amount', 14, 2)->nullable();
            $table->unsignedInteger('dpd')->default(0);                  // days past due
            $table->string('bucket', 20)->nullable();
            $table->string('status', 20)->default('open')->index();      // open, in_progress, promised, partially_paid, closed, withdrawn
            $table->date('last_follow_up_on')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('bucket');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_cases');
    }
};
