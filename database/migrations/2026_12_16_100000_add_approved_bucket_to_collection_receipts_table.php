<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collection_receipts', fn (Blueprint $t) => $t->string('approved_bucket', 10)->nullable()->after('approved_by_role'));
    }

    public function down(): void
    {
        Schema::table('collection_receipts', fn (Blueprint $t) => $t->dropColumn('approved_bucket'));
    }
};
