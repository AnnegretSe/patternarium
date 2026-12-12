<?php

use App\Support\Login;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Release 2, ticket 11: comments get an author (SPEC: Login und Personen).
 *
 * Only a column is added to comments; users is not touched. When a person is removed
 * their comments stay and lose the author ("former person"). Comments written before
 * this release belong to the managing (default) person.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
        });

        DB::table('comments')->whereNull('user_id')->update(['user_id' => Login::manager()->id]);
    }

    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
