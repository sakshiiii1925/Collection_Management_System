<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collection_cases', function (Blueprint $table) {
            // Taken from the "Tl Emp Id" / "Pm Emp Id" columns of the allocation file,
            // so they can see the case even when the FOS has no FOS Mapping.
            $table->foreignId('team_leader_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('product_manager_id')->nullable()->constrained('employees')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('collection_cases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('team_leader_id');
            $table->dropConstrainedForeignId('product_manager_id');
        });
    }
};
