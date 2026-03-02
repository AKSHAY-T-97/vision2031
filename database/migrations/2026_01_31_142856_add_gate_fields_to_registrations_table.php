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
        Schema::table('registrations', function (Blueprint $table) {
            $table->foreignId('gate_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('gate_session_id')->nullable()->constrained('gate_sessions')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropForeign(['gate_id']);
            $table->dropForeign(['gate_session_id']);
            $table->dropColumn(['gate_id', 'gate_session_id']);
        });
    }
};
