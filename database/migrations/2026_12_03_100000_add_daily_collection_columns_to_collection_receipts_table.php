<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collection_receipts', function (Blueprint $table) {
            $table->string('collection_mode', 30)->nullable()->after('mode');
            $table->string('online_mode', 30)->nullable()->after('collection_mode');
            $table->string('payee_type', 30)->nullable()->after('online_mode');

            // Break-up of the paid amount
            $table->decimal('total_emi', 14, 2)->nullable();
            $table->decimal('cbc_amount', 14, 2)->nullable();
            $table->decimal('lpp_amount', 14, 2)->nullable();
            $table->decimal('other_amount', 14, 2)->nullable();
            $table->decimal('fc_amount', 14, 2)->nullable();
            $table->decimal('settlement_amount', 14, 2)->nullable();
            $table->decimal('loan_reenter_amount', 14, 2)->nullable();

            // Cheque / DD / transfer details
            $table->date('cheque_date')->nullable();
            $table->string('cheque_no', 40)->nullable();
            $table->string('micr_no', 40)->nullable();
            $table->string('bank_name', 120)->nullable();

            // Repossession / vehicle details
            $table->date('repo_date')->nullable();
            $table->string('repo_kit_no', 60)->nullable();
            $table->date('parking_date')->nullable();
            $table->string('yard_name', 120)->nullable();
            $table->string('vehicle_model', 120)->nullable();
            $table->string('vehicle_reg_no', 40)->nullable();
            $table->string('vehicle_engine_no', 60)->nullable();
            $table->string('chassis_no', 60)->nullable();
            $table->string('repo_col_type', 60)->nullable();
            $table->string('repo_team', 120)->nullable();
            $table->boolean('vehicle_handover')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('collection_receipts', function (Blueprint $table) {
            $table->dropColumn([
                'collection_mode', 'online_mode', 'payee_type', 'total_emi', 'cbc_amount', 'lpp_amount', 'other_amount',
                'fc_amount', 'settlement_amount', 'loan_reenter_amount', 'cheque_date', 'cheque_no', 'micr_no', 'bank_name',
                'repo_date', 'repo_kit_no', 'parking_date', 'yard_name', 'vehicle_model', 'vehicle_reg_no',
                'vehicle_engine_no', 'chassis_no', 'repo_col_type', 'repo_team', 'vehicle_handover',
            ]);
        });
    }
};
