<?php

use App\Livewire\ShowPattern;
use App\Models\Comment;
use App\Models\Pattern;
use App\Patterns\DeletePattern;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

it('adds a trimmed comment without author', function () {
    $pattern = Pattern::factory()->create();

    Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->set('commentBody', "  Größe 38 passt gut.\n  ")
        ->call('addComment')
        ->assertHasNoErrors()
        ->assertSet('commentBody', '')
        ->assertSee('Größe 38 passt gut.');

    expect($pattern->comments()->sole()->body)->toBe('Größe 38 passt gut.');
});

it('rejects empty and too long comments', function (string $body, string $rule) {
    $pattern = Pattern::factory()->create();

    Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->set('commentBody', $body)
        ->call('addComment')
        ->assertHasErrors(['commentBody' => $rule]);

    expect(Comment::count())->toBe(0);
})->with([
    'empty' => ['', 'required'],
    'whitespace' => ["  \n\t ", 'required'],
    'too long' => [str_repeat('a', 5001), 'max'],
]);

it('lists comments newest first with date', function () {
    $pattern = Pattern::factory()->create();
    Carbon::setTestNow('2026-03-01 10:00');
    $pattern->comments()->create(['body' => 'Older note']);
    Carbon::setTestNow('2026-04-02 10:00');
    $pattern->comments()->create(['body' => 'Newer note']);
    Carbon::setTestNow();

    $this->get(route('patterns.show', $pattern))
        ->assertSeeInOrder(['Newer note', 'Older note'])
        ->assertSee('2. April 2026');
});

it('escapes comments and keeps line breaks', function () {
    $pattern = Pattern::factory()->create();
    $pattern->comments()->create(['body' => "<b>bold</b>\nsecond line"]);

    $this->get(route('patterns.show', $pattern))
        ->assertSee('&lt;b&gt;bold&lt;/b&gt;', false)
        ->assertDontSee('<b>bold</b>', false)
        ->assertSee('whitespace-pre-line', false);
});

it('deletes a comment after confirmation', function () {
    $pattern = Pattern::factory()->create();
    $comment = $pattern->comments()->create(['body' => 'Remove me']);

    $this->get(route('patterns.show', $pattern))
        ->assertSee('wire:confirm="'.e(__('comments.delete_confirm')).'"', false);

    Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->call('deleteComment', $comment->id)
        ->assertDontSee('Remove me');

    expect($comment->fresh())->toBeNull();
});

it('refuses to delete a comment of another pattern', function () {
    $pattern = Pattern::factory()->create();
    $foreign = Pattern::factory()->create()->comments()->create(['body' => 'Not yours']);

    Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->call('deleteComment', $foreign->id)
        ->assertNotFound();

    expect($foreign->fresh())->not->toBeNull();
});

it('removes comments together with the pattern', function () {
    $pattern = Pattern::factory()->create();
    $pattern->comments()->create(['body' => 'Gone too']);

    app(DeletePattern::class)($pattern);

    expect(Comment::count())->toBe(0);
});

it('shows a hint when there are no comments yet', function () {
    $this->get(route('patterns.show', Pattern::factory()->create()))
        ->assertSee(__('comments.none'));
});
