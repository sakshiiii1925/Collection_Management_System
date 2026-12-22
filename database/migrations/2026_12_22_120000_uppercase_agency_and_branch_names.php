<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Agency and branch names are written in capital letters (the allocation upload must use the same spelling). */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['agencies', 'branches'] as $table) {
            DB::table($table)->update(['name' => DB::raw('UPPER(name)')]);
        }
    }

    public function down(): void
    {
        // the original capitalisation is not kept
    }
};
