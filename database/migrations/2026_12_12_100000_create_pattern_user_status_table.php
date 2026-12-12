<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Release 2, ticket 04: the status is per person (several people may share one
 * collection once the optional login exists). Without a login everything belongs to
 * the default user, created here exactly once, like the predefined categories.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('users')->where('email', User::DEFAULT_EMAIL)->exists()) {
            DB::table('users')->insert([
                'name' => User::DEFAULT_NAME,
                'email' => User::DEFAULT_EMAIL,
                // Nobody signs in with this; the optional login sets real passwords.
                'password' => Hash::make(Str::random(64)),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::create('pattern_user_status', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pattern_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // App\Enums\PatternStatus; no row = no status.
            $table->string('status');
            $table->timestamps();

            $table->unique(['pattern_id', 'user_id']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pattern_user_status');
        // The default user stays: later data may belong to it.
    }
};
