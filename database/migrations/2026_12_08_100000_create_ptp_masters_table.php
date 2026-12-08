<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** PTP Master (Reports sidebar): call / visit disposition codes, loaded from database/data/ptp_masters.csv. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ptp_masters', function (Blueprint $table) {
            $table->id();
            $table->string('sub_code', 30);
            $table->string('bank_remark', 255);
            $table->string('remarks', 150);
            $table->string('type', 10)->nullable();   // TC, FV, CF ...
            $table->timestamps();

            $table->index('sub_code');
            $table->index('type');
        });

        $file = database_path('data/ptp_masters.csv');
        if (is_file($file) && ($h = fopen($file, 'r'))) {
            fgetcsv($h); // header
            $now = now();
            $batch = [];
            while (($r = fgetcsv($h)) !== false) {
                if (count($r) < 3 || trim($r[0]) === '') {
                    continue;
                }
                $batch[] = ['sub_code' => $r[0], 'bank_remark' => $r[1], 'remarks' => $r[2],
                    'type' => ($r[3] ?? '') !== '' ? $r[3] : null, 'created_at' => $now, 'updated_at' => $now];
            }
            fclose($h);
            foreach (array_chunk($batch, 100) as $chunk) {
                DB::table('ptp_masters')->insert($chunk);
            }
        }

        // ptp_master.create: Super Admin and Manager, additively (admins can change it on Roles & Permissions)
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $perm = Permission::firstOrCreate(['name' => 'ptp_master.create', 'guard_name' => 'web']);
        foreach (['Super Admin', 'Manager'] as $name) {
            Role::where('name', $name)->where('guard_name', 'web')->first()?->givePermissionTo($perm);
        }
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('ptp_masters');
    }
};
