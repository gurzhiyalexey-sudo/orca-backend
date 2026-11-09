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
        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('intro');
            $table->string('category');
            $table->enum('cut_group', ['cubes', 'slices', 'sticks', 'grater']);
            $table->string('cut');
            $table->string('short_cut');
            $table->string('time');
            $table->json('ingredients');
            $table->json('steps');
            $table->text('footnote')->nullable();
            $table->string('tip_title')->nullable();
            $table->text('tip')->nullable();
            $table->string('image_path');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recipes');
    }
};

