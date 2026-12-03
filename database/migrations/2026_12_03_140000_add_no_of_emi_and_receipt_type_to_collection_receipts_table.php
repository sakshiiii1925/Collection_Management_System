<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collection_receipts', function (Blueprint $table) {
            $table->unsignedSmallInteger('no_of_emi')->nullable();
            $table->string('receipt_type', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('collection_receipts', function (Blueprint $table) {
            $table->dropColumn(['no_of_emi', 'receipt_type']);
        });
    }
};
