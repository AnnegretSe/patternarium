<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            // Fixed key of predefined tags; null for custom ones.
            $table->string('key')->nullable()->unique();
            $table->string('name_de')->nullable();
            $table->string('name_en')->nullable();
            $table->timestamps();
        });

        Schema::create('pattern_tag', function (Blueprint $table) {
            $table->foreignId('pattern_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['pattern_id', 'tag_id']);
            $table->index('tag_id');
        });

        // Predefined tags (SPEC: Vordefinierte Tags), created once like the categories.
        $now = now();
        DB::table('tags')->insert([
            ['key' => 'unisex', 'name_de' => 'Unisex', 'name_en' => 'Unisex', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'woven', 'name_de' => 'Webware', 'name_en' => 'Woven fabric', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'stretch', 'name_de' => 'Dehnbare Stoffe', 'name_en' => 'Stretch fabric', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('pattern_tag');
        Schema::dropIfExists('tags');
    }
};
