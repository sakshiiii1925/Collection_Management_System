<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Agencies and branches are fixed (no management screen), so they are created here.
 * Safe to run on a database that already has some of them.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        foreach ([['ODFC', 'ODFC'], ['OM-CONSULTANT', 'Om Consultant']] as [$code, $name]) {
            DB::table('agencies')->updateOrInsert(
                ['code' => $code],
                ['name' => $name, 'status' => 'active', 'updated_at' => $now, 'created_at' => $now, 'deleted_at' => null]
            );
        }

        // All branches belong to the main agency (ODFC). Each case still carries its own agency.
        $agencyId = DB::table('agencies')->where('code', 'ODFC')->value('id');

        foreach (['BARAMATI', 'PANDHARPUR', 'SATARA', 'AHMEDNAGAR'] as $branch) {
            // Reuse a branch with the same name if one was added earlier by hand
            $existing = DB::table('branches')->whereRaw('UPPER(name) = ?', [$branch])->value('id');

            if ($existing) {
                DB::table('branches')->where('id', $existing)->update(['status' => 'active', 'deleted_at' => null]);
            } else {
                DB::table('branches')->insert([
                    'agency_id' => $agencyId, 'name' => $branch, 'code' => $branch,
                    'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Intentionally empty: cases may already reference these rows.
    }
};
