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
        Schema::table('patterns', function (Blueprint $table) {
            // null = no PDF to make a thumbnail from; otherwise pending | ready | failed.
            $table->string('thumbnail_status')->nullable();
            // Changes with every new thumbnail; part of its URL so browsers reload it.
            $table->timestamp('thumbnail_updated_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('patterns', function (Blueprint $table) {
            $table->dropColumn(['thumbnail_status', 'thumbnail_updated_at']);
        });
    }
};
