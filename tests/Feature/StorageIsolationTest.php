<?php

use App\Models\Pattern;
use App\Patterns\DeletePattern;
use Illuminate\Support\Facades\Storage;

it('never lets a test touch the real storage folders', function () {
    foreach (array_keys(config('filesystems.disks')) as $disk) {
        expect(Storage::disk($disk)->path(''))->not->toStartWith(storage_path('app'));
    }
});

it('deletes only the faked folder when a test deletes a pattern', function () {
    $marker = storage_path('app/patterns/1/.isolation-check');
    $realFolderExisted = is_dir(dirname($marker));

    $pattern = Pattern::factory()->create();
    expect($pattern->id)->toBe(1);
    app(DeletePattern::class)($pattern);

    // The real folder of pattern 1 (if the developer has one) is untouched.
    expect(is_dir(dirname($marker)))->toBe($realFolderExisted);
});
