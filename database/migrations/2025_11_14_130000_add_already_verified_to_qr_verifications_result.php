<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add 'already_verified' to the enum values for `result` column.
        // Use a raw statement since Laravel's schema builder doesn't modify enum lists directly.
        DB::statement("ALTER TABLE `qr_verifications` MODIFY `result` ENUM('pending','success','failed','already_verified') NOT NULL DEFAULT 'pending'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to original enum values. Note: this will fail if rows contain 'already_verified'.
        DB::statement("ALTER TABLE `qr_verifications` MODIFY `result` ENUM('pending','success','failed') NOT NULL DEFAULT 'pending'");
    }
};
