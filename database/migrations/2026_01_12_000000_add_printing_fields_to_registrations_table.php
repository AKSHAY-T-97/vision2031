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
            $table->unsignedInteger('prints_count')->default(0)->after('checked_in_at');
            $table->string('print_status')->nullable()->after('prints_count');
            $table->timestamp('last_printed_at')->nullable()->after('print_status');
            $table->foreignId('printed_by_id')->nullable()->after('last_printed_at')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn(['prints_count', 'print_status', 'last_printed_at']);
            $table->dropConstrainedForeignId('printed_by_id');
        });
    }
};
