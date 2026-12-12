<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Release 2, ticket 09: the optional login (SPEC: Login und Personen).
 *
 * Only columns are added. The users table is deliberately not rebuilt (e.g. to make
 * email nullable): on SQLite that means dropping and recreating it, which could
 * cascade into pattern_user_status. People get a generated placeholder e-mail instead
 * (see User::booted()).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_manager')->default(false);
            // Per-person UI settings (ticket 12).
            $table->json('settings')->nullable();
            $table->unique('name');
        });

        // Without a login the default person runs the app and manages the people.
        DB::table('users')->where('email', User::DEFAULT_EMAIL)->update(['is_manager' => true]);

        // App-wide settings that are not per person, e.g. whether the login is on.
        Schema::create('app_settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_settings');

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['name']);
            $table->dropColumn(['is_manager', 'settings']);
        });
    }
};
