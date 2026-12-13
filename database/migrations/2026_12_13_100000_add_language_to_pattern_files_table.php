<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pattern_files', function (Blueprint $table) {
            // Release 4, ticket 01: language code of the file (de, en …); null = unknown.
            $table->string('language', 8)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pattern_files', function (Blueprint $table) {
            $table->dropColumn('language');
        });
    }
};
