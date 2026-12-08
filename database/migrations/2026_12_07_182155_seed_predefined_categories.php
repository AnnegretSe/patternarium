<?php

use Database\Seeders\CategorySeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Creates the predefined categories exactly once ("beim ersten Start"). As a migration
 * it never runs again, so predefined categories the user deleted stay deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new CategorySeeder)->run();
    }

    public function down(): void
    {
        // Categories may hold patterns by now; nothing is removed.
    }
};
