<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // The complete listings schema is provided by the earlier 2025 migration.
        // Keep this generated migration harmless for databases that already ran it.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The listings table belongs to the earlier migration and is rolled back there.
    }
};
