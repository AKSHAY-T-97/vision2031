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
        Schema::table('participation_types', function (Blueprint $table) {
            $table->string('code')->nullable()->after('slug');
        });

        DB::table('participation_types')
            ->whereNull('code')
            ->where('slug', 'delegate')
            ->update(['code' => 'DEL']);

        DB::table('participation_types')
            ->whereNull('code')
            ->where('slug', 'speaker')
            ->update(['code' => 'SPK']);

        DB::table('participation_types')
            ->whereNull('code')
            ->where('slug', 'official')
            ->update(['code' => 'OFF']);

        DB::table('participation_types')
            ->whereNull('code')
            ->where('slug', 'partner')
            ->update(['code' => 'PRT']);

        DB::table('participation_types')
            ->whereNull('code')
            ->where('slug', 'sponsor')
            ->update(['code' => 'SPN']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('participation_types', function (Blueprint $table) {
            $table->dropColumn('code');
        });
    }
};
