<?php

use App\Enums\ContentType;
use App\Enums\PaperFormat;
use App\Files\FileProperties;
use App\Files\PatternFileStore;
use App\Models\Pattern;
use App\Models\PatternFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\DummyPdf;

/**
 * Collects every URL the browser would load or follow from the given HTML:
 * src/href/action/srcset attributes and CSS url(...) references.
 *
 * @return list<string>
 */
function referencedUrls(string $html): array
{
    preg_match_all('/\b(?:src|href|action|poster|data|srcset)\s*=\s*["\']([^"\']+)["\']/i', $html, $attributes);
    preg_match_all('/url\(\s*["\']?([^"\')]+)/i', $html, $cssUrls);
    preg_match_all('/@import\s+["\']([^"\']+)/i', $html, $imports);

    return [...$attributes[1], ...$cssUrls[1], ...$imports[1]];
}

it('references no external hosts', function (Closure $url) {
    Storage::fake(PatternFile::DISK);
    $pattern = Pattern::factory()->create();
    $file = app(PatternFileStore::class)->store(
        $pattern,
        DummyPdf::upload('Anleitung.pdf'),
        new FileProperties(ContentType::Instructions, PaperFormat::A4, false, false),
    );
    $ownHost = parse_url(config('app.url'), PHP_URL_HOST);

    $html = $this->get($url($pattern, $file))->assertOk()->getContent();

    $external = array_filter(referencedUrls($html), function (string $url) use ($ownHost) {
        $url = trim($url);
        if (str_starts_with($url, '//')) {
            return true;
        }
        $host = parse_url($url, PHP_URL_HOST);

        return $host !== null && $host !== $ownHost;
    });

    expect($external)->toBe([]);
})->with([
    'library' => fn () => route('library'),
    'create' => fn () => route('patterns.create'),
    'settings' => fn () => route('settings'),
    'pattern' => fn (Pattern $pattern) => route('patterns.show', $pattern),
    'pdf viewer' => fn (Pattern $pattern, PatternFile $file) => route('pattern-files.preview', $file),
]);
