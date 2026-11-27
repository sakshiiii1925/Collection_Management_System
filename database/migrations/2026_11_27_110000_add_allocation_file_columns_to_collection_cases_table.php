<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collection_cases', function (Blueprint $table) {
            $table->date('allocation_date')->nullable();
            $table->string('lot_no', 40)->nullable();
            $table->decimal('pos_amount', 14, 2)->nullable();
            $table->decimal('mad_amount', 14, 2)->nullable();
            $table->string('bank_status', 60)->nullable();
            $table->string('source_case_status', 60)->nullable();
            $table->json('import_data')->nullable(); // every other column of the uploaded row
        });
    }

    public function down(): void
    {
        Schema::table('collection_cases', function (Blueprint $table) {
            $table->dropColumn(['allocation_date', 'lot_no', 'pos_amount', 'mad_amount', 'bank_status', 'source_case_status', 'import_data']);
        });
    }
};
