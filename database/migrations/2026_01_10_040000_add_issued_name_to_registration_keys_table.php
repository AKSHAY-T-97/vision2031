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
        Schema::table('registration_keys', function (Blueprint $table) {
            if (!Schema::hasColumn('registration_keys', 'issued_to_name')) {
                $table->string('issued_to_name')->nullable()->after('issued_to_email');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registration_keys', function (Blueprint $table) {
            if (Schema::hasColumn('registration_keys', 'issued_to_name')) {
                $table->dropColumn('issued_to_name');
            }
        });
    }
};
