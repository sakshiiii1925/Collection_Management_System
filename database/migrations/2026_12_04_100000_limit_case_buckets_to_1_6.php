<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Buckets are now 1 to 6 (plus WOFF). Existing bucket 0 becomes 1 and bucket 7 becomes 6. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('collection_cases')->where('bucket', '0')->update(['bucket' => '1']);
        DB::table('collection_cases')->where('bucket', '7')->update(['bucket' => '6']);
    }

    public function down(): void
    {
        // Not reversible: the original 0 / 7 buckets cannot be told apart from 1 / 6.
    }
};
