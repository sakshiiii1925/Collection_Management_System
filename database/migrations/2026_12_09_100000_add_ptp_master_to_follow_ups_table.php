<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Follow-up results are now picked from the PTP Master (TC codes for TCO, FV codes for FOS). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('follow_ups', function (Blueprint $table) {
            $table->foreignId('ptp_master_id')->nullable()->after('outcome')->constrained('ptp_masters')->nullOnDelete();
            $table->string('ptp_sub_code', 30)->nullable()->after('ptp_master_id'); // kept even if the master row is edited / removed
            $table->index('ptp_sub_code');
        });
    }

    public function down(): void
    {
        Schema::table('follow_ups', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ptp_master_id');
            $table->dropIndex(['ptp_sub_code']);
            $table->dropColumn('ptp_sub_code');
        });
    }
};
