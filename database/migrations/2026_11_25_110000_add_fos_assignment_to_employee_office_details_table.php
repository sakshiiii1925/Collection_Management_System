<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_office_details', function (Blueprint $table) {
            if (! Schema::hasColumn('employee_office_details', 'finance_name')) {
                $table->string('finance_name', 150)->nullable();
            }
            $table->string('team_leader_name', 150)->nullable();
            $table->string('product_manager_name', 150)->nullable();
            $table->string('telecaller_name', 150)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('employee_office_details', function (Blueprint $table) {
            $table->dropColumn(['team_leader_name', 'product_manager_name', 'telecaller_name']);
        });
    }
};
