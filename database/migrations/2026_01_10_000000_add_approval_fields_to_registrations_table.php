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
            if (!Schema::hasColumn('registrations', 'approval_status')) {
                $table->string('approval_status', 20)
                    ->default('approved')
                    ->after('registration_type');
            }

            if (!Schema::hasColumn('registrations', 'approved_at')) {
                $table->timestamp('approved_at')
                    ->nullable()
                    ->after('approval_status');
            }

            if (!Schema::hasColumn('registrations', 'approved_by')) {
                $table->foreignId('approved_by')
                    ->nullable()
                    ->after('approved_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            if (Schema::hasColumn('registrations', 'approved_by')) {
                $table->dropForeign(['approved_by']);
                $table->dropColumn('approved_by');
            }

            if (Schema::hasColumn('registrations', 'approved_at')) {
                $table->dropColumn('approved_at');
            }

            if (Schema::hasColumn('registrations', 'approval_status')) {
                $table->dropColumn('approval_status');
            }
        });
    }
};
