<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Release 2: the fact sheet (Steckbrief), free text as written in the instructions.
 * Column names are spelled out (not taken from the enum) so the migration never changes.
 */
return new class extends Migration
{
    private const COLUMNS = ['sizes', 'fabric_recommendation', 'fabric_requirement', 'yarn', 'yarn_amount', 'needle_size', 'gauge', 'notions'];

    public function up(): void
    {
        Schema::table('patterns', function (Blueprint $table) {
            foreach (self::COLUMNS as $column) {
                $table->text($column)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('patterns', function (Blueprint $table) {
            $table->dropColumn(self::COLUMNS);
        });
    }
};
