<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_office_details', function (Blueprint $table) {
            $table->string('finance_name', 150)->nullable()->after('firm_name');
        });
    }

    public function down(): void
    {
        Schema::table('employee_office_details', function (Blueprint $table) {
            $table->dropColumn('finance_name');
        });
    }
};
