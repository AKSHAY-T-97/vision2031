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
        Schema::table('invitations', function (Blueprint $table) {
            $table->string('import_source')->nullable()->after('participation_type');
            $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete()->after('import_source');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->dropForeign(['imported_by']);
            $table->dropColumn(['import_source', 'imported_by']);
        });
    }
};
