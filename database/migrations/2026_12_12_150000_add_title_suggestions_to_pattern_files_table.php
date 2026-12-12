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
        Schema::table('pattern_files', function (Blueprint $table) {
            // Release 2, ticket 01: title suggestions read from the PDF (JSON list of
            // strings); null = not read yet, [] = read, nothing found.
            $table->json('title_suggestions')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pattern_files', function (Blueprint $table) {
            $table->dropColumn('title_suggestions');
        });
    }
};
