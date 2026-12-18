<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every product of a FOS can have its own full mapping: Team Leader, Product Manager, Manager, Telecaller and Finance
 * (one row per FOS and product, like the FOS mapping upload file). A blank column falls back to the FOS's default in
 * employee_office_details. The table keeps its name; it now holds the whole per-product mapping.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fos_product_managers', function (Blueprint $table) {
            $table->string('product_manager_name', 150)->nullable()->change();
            $table->string('team_leader_name', 150)->nullable()->after('product');
            $table->string('manager_name', 150)->nullable()->after('product_manager_name');
            $table->string('telecaller_name', 150)->nullable()->after('manager_name');
            $table->string('finance_name', 150)->nullable()->after('telecaller_name');

            $table->index('team_leader_name');
            $table->index('manager_name');
            $table->index('telecaller_name');
        });
    }

    public function down(): void
    {
        Schema::table('fos_product_managers', function (Blueprint $table) {
            $table->dropIndex(['team_leader_name']);
            $table->dropIndex(['manager_name']);
            $table->dropIndex(['telecaller_name']);
            $table->dropColumn(['team_leader_name', 'manager_name', 'telecaller_name', 'finance_name']);
        });
    }
};
