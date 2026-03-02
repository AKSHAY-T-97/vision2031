<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gate_scans', function (Blueprint $table) {
            $table->foreignId('gate_session_id')->nullable()->after('gate_id')->constrained('gate_sessions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('gate_scans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('gate_session_id');
        });
    }
};
