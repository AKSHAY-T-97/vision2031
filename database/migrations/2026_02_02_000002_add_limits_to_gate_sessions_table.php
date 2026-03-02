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
        Schema::table('gate_sessions', function (Blueprint $table) {
            $table->unsignedInteger('registration_limit')->nullable()->after('status');
            $table->unsignedInteger('entry_limit')->nullable()->after('registration_limit');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gate_sessions', function (Blueprint $table) {
            $table->dropColumn(['registration_limit', 'entry_limit']);
        });
    }
};
