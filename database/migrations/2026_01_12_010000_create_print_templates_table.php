<?php

use App\Models\PrintTemplate;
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
        Schema::create('print_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('page_size');
            $table->string('orientation')->default('portrait');
            $table->decimal('width_mm', 8, 2)->unsigned()->nullable();
            $table->decimal('height_mm', 8, 2)->unsigned()->nullable();
            $table->decimal('margin_top_mm', 6, 2)->unsigned()->nullable();
            $table->decimal('margin_right_mm', 6, 2)->unsigned()->nullable();
            $table->decimal('margin_bottom_mm', 6, 2)->unsigned()->nullable();
            $table->decimal('margin_left_mm', 6, 2)->unsigned()->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        DB::table('print_templates')->insert([
            'name' => 'Default A4',
            'page_size' => 'a4',
            'orientation' => 'portrait',
            'margin_top_mm' => 10,
            'margin_right_mm' => 10,
            'margin_bottom_mm' => 10,
            'margin_left_mm' => 10,
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('print_templates');
    }
};
