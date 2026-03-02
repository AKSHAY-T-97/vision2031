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
        Schema::create('topic_selections', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('slot_allotted_options', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('session_durations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('panel_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('travel_modes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('speaker_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $table->string('speaker_category');
            $table->foreignId('topic_selection_id')->constrained('topic_selections');
            $table->string('topic_title');
            $table->text('topic_description')->nullable();
            $table->foreignId('slot_allotted_option_id')->constrained('slot_allotted_options');
            $table->foreignId('session_duration_id')->constrained('session_durations');
            $table->foreignId('panel_role_id')->nullable()->constrained('panel_roles');
            $table->foreignId('travel_mode_id')->constrained('travel_modes');
            $table->string('travel_confirmation_status');
            $table->text('travel_details')->nullable();
            $table->boolean('accommodation_required');
            $table->string('accommodation_confirmation_status')->nullable();
            $table->string('room_number')->nullable();
            $table->boolean('local_conveyance_required');
            $table->text('pickup_drop_details')->nullable();
            $table->text('additional_information')->nullable();
            $table->timestamps();

            $table->unique('registration_id');
        });

        DB::table('topic_selections')->insert([
            ['name' => 'General', 'sort_order' => 1],
        ]);

        DB::table('slot_allotted_options')->insert([
            ['name' => 'Stage 1 - Morning - Time', 'sort_order' => 1],
            ['name' => 'Stage 1 - Afternoon - Time', 'sort_order' => 2],
            ['name' => 'Stage 2 - Morning - Time', 'sort_order' => 3],
            ['name' => 'Stage 2 - Afternoon - Time', 'sort_order' => 4],
        ]);

        DB::table('session_durations')->insert([
            ['name' => '15 Minutes', 'sort_order' => 1],
            ['name' => '20 Minutes', 'sort_order' => 2],
            ['name' => '30 Minutes', 'sort_order' => 3],
            ['name' => '45 Minutes', 'sort_order' => 4],
        ]);

        DB::table('panel_roles')->insert([
            ['name' => 'Moderator', 'sort_order' => 1],
            ['name' => 'Panelist', 'sort_order' => 2],
        ]);

        DB::table('travel_modes')->insert([
            ['name' => 'By Own', 'sort_order' => 1],
            ['name' => 'Arranged by KSITM', 'sort_order' => 2],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('speaker_details');
        Schema::dropIfExists('travel_modes');
        Schema::dropIfExists('panel_roles');
        Schema::dropIfExists('session_durations');
        Schema::dropIfExists('slot_allotted_options');
        Schema::dropIfExists('topic_selections');
    }
};
