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
            if (!Schema::hasColumn('registration_keys', 'source')) {
                $table->string('source', 20)->default('manual')->after('participation_type');
            }
            if (!Schema::hasColumn('registration_keys', 'issued_to_mobile')) {
                $table->string('issued_to_mobile', 20)->nullable()->after('source');
            }
            if (!Schema::hasColumn('registration_keys', 'issued_to_email')) {
                $table->string('issued_to_email')->nullable()->after('issued_to_mobile');
            }
            if (!Schema::hasColumn('registration_keys', 'batch_code')) {
                $table->string('batch_code', 30)->nullable()->after('issued_to_email');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registration_keys', function (Blueprint $table) {
            if (Schema::hasColumn('registration_keys', 'batch_code')) {
                $table->dropColumn('batch_code');
            }
            if (Schema::hasColumn('registration_keys', 'issued_to_email')) {
                $table->dropColumn('issued_to_email');
            }
            if (Schema::hasColumn('registration_keys', 'issued_to_mobile')) {
                $table->dropColumn('issued_to_mobile');
            }
            if (Schema::hasColumn('registration_keys', 'source')) {
                $table->dropColumn('source');
            }
        });
    }
};
