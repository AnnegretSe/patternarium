<?php

use App\Livewire\ShowPattern;
use App\Models\Comment;
use App\Models\Pattern;
use App\Models\User;
use App\Support\Login;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

/*
 * Release 2, ticket 11: every comment knows its author (SPEC: Login und Personen).
 * Names are shown only while the login is on.
 */

it('stores the current person as author of a new comment', function () {
    $pattern = Pattern::factory()->create();

    Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->set('commentBody', 'Ärmel 2 cm länger')
        ->call('addComment');

    expect($pattern->comments()->sole()->user_id)->toBe(Login::manager()->id);
});

it('stores the signed-in person as author', function () {
    Login::enable(Login::manager(), 'Anni', 'geheim123');
    $mia = User::factory()->create(['name' => 'Mia']);
    $pattern = Pattern::factory()->create();

    $this->actingAs($mia);
    Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->set('commentBody', 'Passt gut')
        ->call('addComment');

    expect($pattern->comments()->sole()->user_id)->toBe($mia->id);
});

it('shows the author name only while the login is on', function () {
    $pattern = Pattern::factory()->create();
    $manager = Login::manager();
    Comment::forceCreate(['pattern_id' => $pattern->id, 'body' => 'Notiz', 'user_id' => $manager->id]);

    $this->get(route('patterns.show', $pattern))
        ->assertDontSee('data-comment-author', false);

    Login::enable($manager, 'Anni', 'geheim123');
    $this->actingAs($manager->refresh())
        ->get(route('patterns.show', $pattern))
        ->assertSee('data-comment-author', false)
        ->assertSeeText('Anni');
});

it('keeps comments of a removed person and shows them as former person', function () {
    $manager = Login::manager();
    Login::enable($manager, 'Anni', 'geheim123');
    $mia = User::factory()->create(['name' => 'Mia']);
    $pattern = Pattern::factory()->create();
    $comment = Comment::forceCreate(['pattern_id' => $pattern->id, 'body' => 'Notiz von Mia', 'user_id' => $mia->id]);

    $mia->delete();

    expect($comment->fresh())->not->toBeNull()
        ->and($comment->fresh()->user_id)->toBeNull();

    $this->actingAs($manager->refresh())
        ->get(route('patterns.show', $pattern))
        ->assertSeeText('Notiz von Mia')
        ->assertSeeText(__('comments.former_person'));
});

it('gives existing comments to the default person when migrating', function () {
    $migration = require database_path('migrations/2026_12_12_140000_add_user_id_to_comments_table.php');
    $pattern = Pattern::factory()->create();

    $migration->down();
    expect(Schema::hasColumn('comments', 'user_id'))->toBeFalse();
    DB::table('comments')->insert(['pattern_id' => $pattern->id, 'body' => 'Alt', 'created_at' => now(), 'updated_at' => now()]);

    $migration->up();

    expect(Comment::sole()->user_id)->toBe(Login::manager()->id);
});
