<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payout_rules', function (Blueprint $table) {
            $table->id();
            $table->string('allocation_type', 20)->default('ALLOCATED'); // ALLOCATED, PICKUP, REFERAL, RESTRUCTURE
            $table->string('branch_name', 60);
            $table->string('finance_name', 60);
            $table->string('product', 30)->nullable();     // null = any product
            $table->string('bucket', 10)->nullable();      // X, 1..12, MATURE, WOFF; null = any bucket
            $table->string('case_status', 20)->nullable(); // stable, normal, rollback, regular, foreclose, settlement, cbclpp, repo

            // The slab: resolution % of the FOS's cases (percent) or POS amount of the case (amount)
            $table->string('slab_basis', 10)->default('percent');
            $table->decimal('slab_from', 16, 2)->nullable();
            $table->decimal('slab_to', 16, 2)->nullable();

            $table->decimal('payout_percent', 6, 2)->nullable();
            $table->decimal('pay_rate_per_case', 10, 2)->nullable();

            // Kept from the file; not used by the payout calculation yet
            $table->decimal('foreclose_set_pos', 14, 2)->nullable();
            $table->decimal('foreclose_set_amt', 14, 2)->nullable();
            $table->decimal('foreclose_percent', 6, 2)->nullable();
            $table->decimal('settlement_percent', 6, 2)->nullable();
            $table->decimal('repo_amount', 10, 2)->nullable();
            $table->decimal('cbc_lpp_rate', 10, 2)->nullable();
            $table->decimal('cbc_lpp_target_percent', 6, 2)->nullable();
            $table->decimal('cbc_lpp_below_percent', 6, 2)->nullable();

            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('source_row')->nullable(); // line number in the uploaded file
            $table->timestamps();

            $table->index(['finance_name', 'branch_name', 'product', 'bucket', 'case_status'], 'payout_rules_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payout_rules');
    }
};
