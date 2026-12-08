<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('craft')->index();
            // Deleting a category with subcategories is refused (ticket 10), the database agrees.
            $table->foreignId('parent_id')->nullable()->constrained('categories')->restrictOnDelete();
            // Fixed key of predefined categories, e.g. "women.tops"; null for custom ones.
            $table->string('key')->nullable();
            $table->string('name_de')->nullable();
            $table->string('name_en')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['craft', 'key']);
        });

        Schema::create('category_pattern', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pattern_id')->constrained()->cascadeOnDelete();
            $table->primary(['category_id', 'pattern_id']);
            $table->index('pattern_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_pattern');
        Schema::dropIfExists('categories');
    }
};
