<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A FOS works several products and every product can have its own Product Manager.
 * employee_office_details.product_manager_name stays as the DEFAULT product manager, used for a product that has no row here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fos_product_managers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('product', 100);
            $table->string('product_manager_name', 150);
            $table->timestamps();

            $table->unique(['employee_id', 'product']);
            $table->index('product_manager_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fos_product_managers');
    }
};
