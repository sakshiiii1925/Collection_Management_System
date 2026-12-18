<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

// FOS payout was removed from the project: drop its structure table if it was ever created.
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('payout_rules');
    }

    public function down(): void
    {
        // nothing to restore
    }
};
