<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_office_details', function (Blueprint $table) {
            $table->string('pay_type', 30)->nullable()->after('employee_type');
            $table->string('salary_commission', 100)->nullable()->after('pay_type');
        });
    }

    public function down(): void
    {
        Schema::table('employee_office_details', function (Blueprint $table) {
            $table->dropColumn(['pay_type', 'salary_commission']);
        });
    }
};
