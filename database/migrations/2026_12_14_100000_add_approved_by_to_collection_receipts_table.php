<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Who approved a receipt (free-text name + role), shown to both Manager and TCO (tele caller). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collection_receipts', function (Blueprint $table) {
            $table->string('approved_by_name', 120)->nullable()->after('verified_at');
            $table->string('approved_by_role', 40)->nullable()->after('approved_by_name');
        });

        // Backfill receipts approved before this change from the approving user's account name.
        DB::table('collection_receipts')
            ->where('status', 'verified')->whereNotNull('verified_by')
            ->update(['approved_by_name' => DB::raw('(select name from users where users.id = collection_receipts.verified_by)')]);
    }

    public function down(): void
    {
        Schema::table('collection_receipts', function (Blueprint $table) {
            $table->dropColumn(['approved_by_name', 'approved_by_role']);
        });
    }
};
