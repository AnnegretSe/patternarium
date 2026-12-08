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
        Schema::create('pattern_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pattern_id')->constrained()->cascadeOnDelete();
            // Relative to the "patterns" disk, e.g. "12/files/Anleitung.pdf".
            $table->string('storage_path');
            $table->string('original_name');
            // Plain strings rather than DB enums: the value sets are extensible.
            $table->string('content_type');
            $table->string('paper_format');
            $table->boolean('has_layers')->default(false);
            $table->unsignedBigInteger('size_bytes');
            // Indexed for duplicate detection (possible_duplicate, import).
            $table->char('checksum_sha256', 64)->index();
            $table->boolean('guessed')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pattern_files');
    }
};
