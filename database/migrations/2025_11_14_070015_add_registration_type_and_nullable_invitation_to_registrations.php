<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            if (!Schema::hasColumn('registrations', 'registration_type')) {
                $table->string('registration_type', 20)->default('invitation')->after('category_id');
            }
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropForeign(['invitation_id']);
        });

        DB::statement('ALTER TABLE registrations MODIFY invitation_id BIGINT UNSIGNED NULL');

        Schema::table('registrations', function (Blueprint $table) {
            $table->foreign('invitation_id')->references('id')->on('invitations')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            if (Schema::hasColumn('registrations', 'registration_type')) {
                $table->dropColumn('registration_type');
            }
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropForeign(['invitation_id']);
        });

        DB::statement('ALTER TABLE registrations MODIFY invitation_id BIGINT UNSIGNED NOT NULL');

        Schema::table('registrations', function (Blueprint $table) {
            $table->foreign('invitation_id')->references('id')->on('invitations')->cascadeOnDelete();
        });
    }
};
