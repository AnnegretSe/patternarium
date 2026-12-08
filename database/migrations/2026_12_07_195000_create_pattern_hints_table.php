<?php

use App\Hints\HintChecker;
use App\Models\Pattern;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pattern_hints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pattern_id')->constrained()->cascadeOnDelete();
            $table->string('rule');
            // The other pattern of a possible duplicate (ticket 19); null for all other rules.
            $table->foreignId('related_pattern_id')->nullable()->constrained('patterns')->cascadeOnDelete();
            $table->timestamp('dismissed_at')->nullable();
            $table->timestamps();

            $table->index(['pattern_id', 'rule']);
        });

        // Existing patterns get their hints right away.
        $checker = app(HintChecker::class);
        Pattern::query()->each(fn (Pattern $pattern) => $checker->refresh($pattern));
    }

    public function down(): void
    {
        Schema::dropIfExists('pattern_hints');
    }
};
