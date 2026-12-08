<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pattern_id')->constrained()->cascadeOnDelete();
            // Relative to the "patterns" disk, e.g. "12/images/Cover.jpg".
            $table->string('storage_path');
            $table->string('original_name');
            $table->timestamps();
        });

        Schema::table('patterns', function (Blueprint $table) {
            $table->foreignId('cover_image_id')->nullable()->constrained('images')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('patterns', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cover_image_id');
        });
        Schema::dropIfExists('images');
    }
};
