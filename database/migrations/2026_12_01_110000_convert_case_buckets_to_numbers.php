<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Buckets are now shown as numbers (0, 1, 2, 3, 4) instead of DPD ranges. Converts existing cases. */
return new class extends Migration
{
    private const MAP = ['Current' => '0', '1-30' => '1', '31-60' => '2', '61-90' => '3', '90+' => '4'];

    public function up(): void
    {
        foreach (self::MAP as $old => $new) {
            DB::table('collection_cases')->where('bucket', $old)->update(['bucket' => $new]);
        }
    }

    public function down(): void
    {
        foreach (self::MAP as $old => $new) {
            DB::table('collection_cases')->where('bucket', $new)->update(['bucket' => $old]);
        }
    }
};
