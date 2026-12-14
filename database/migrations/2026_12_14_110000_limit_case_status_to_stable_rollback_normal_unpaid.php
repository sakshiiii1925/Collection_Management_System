<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Case status is now only Stable / Rollback / Normal / Unpaid. Old values are mapped; new cases default to Unpaid. */
return new class extends Migration
{
    public function up(): void
    {
        $map = ['open' => 'unpaid', 'in_progress' => 'unpaid', 'promised' => 'unpaid', 'withdrawn' => 'unpaid', 'partially_paid' => 'stable', 'closed' => 'normal'];
        foreach ($map as $old => $new) {
            DB::table('collection_cases')->where('status', $old)->update(['status' => $new]);
        }

        Schema::table('collection_cases', function (Blueprint $table) {
            $table->string('status', 20)->default('unpaid')->change();
        });
    }

    public function down(): void
    {
        Schema::table('collection_cases', function (Blueprint $table) {
            $table->string('status', 20)->default('open')->change();
        });
    }
};
