<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manufacturers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // Lower-case form of the name; unique, so "nadelwerk" and "NadelWerk" are one
            // manufacturer. SQLite itself folds case for ASCII only (not ä, ö, ü, ß).
            $table->string('normalized_name')->unique();
            $table->timestamps();
        });

        Schema::table('patterns', function (Blueprint $table) {
            $table->foreignId('manufacturer_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('patterns', function (Blueprint $table) {
            $table->dropConstrainedForeignId('manufacturer_id');
        });
        Schema::dropIfExists('manufacturers');
    }
};
