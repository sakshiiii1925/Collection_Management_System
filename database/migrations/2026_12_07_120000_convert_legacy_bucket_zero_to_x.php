<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Buckets now run 1 to 12 plus X (BKT-X), MATURE and WOFF. An old bucket "0" was BKT-X. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('collection_cases')->where('bucket', '0')->update(['bucket' => 'X']);
    }

    public function down(): void
    {
        DB::table('collection_cases')->where('bucket', 'X')->update(['bucket' => '0']);
    }
};
