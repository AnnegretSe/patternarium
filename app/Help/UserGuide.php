<?php

namespace App\Help;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * The user guide (release 4.1, ticket 02). One source for GitHub and the app: the
 * Markdown files in docs/, one per language, rendered here for the help page. Screenshot
 * paths and the language links are pointed at the app's own routes; headings get the
 * same anchors as on GitHub, so the table of contents works in both places.
 */
final class UserGuide
{
    /** Language => file in docs/. */
    public const FILES = ['en' => 'user-guide.md', 'de' => 'user-guide.de.md'];

    /** The guide's language for a wish (e.g. the interface language); English otherwise. */
    public static function language(?string $wanted): string
    {
        return array_key_exists((string) $wanted, self::FILES) ? (string) $wanted : 'en';
    }

    public static function path(string $language): string
    {
        return base_path('docs/'.self::FILES[self::language($language)]);
    }

    public static function screenshotPath(string $language, string $file): ?string
    {
        if (! array_key_exists($language, self::FILES) || preg_match('/^[a-z0-9-]+\.png$/', $file) !== 1) {
            return null;
        }
        $path = base_path("docs/screenshots/{$language}/{$file}");

        return is_file($path) ? $path : null;
    }

    public function html(string $language): string
    {
        $html = (string) Str::markdown(File::get(self::path($language)), [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);

        $html = (string) preg_replace_callback(
            '#<(h[1-3])>(.*?)</\1>#s',
            fn (array $m) => "<{$m[1]} id=\"".e(self::slug($m[2]))."\">{$m[2]}</{$m[1]}>",
            $html,
        );

        $html = (string) preg_replace_callback(
            '#src="screenshots/([a-z]{2})/([a-z0-9-]+\.png)"#',
            fn (array $m) => 'src="'.e(route('help.screenshot', ['language' => $m[1], 'file' => $m[2]])).'" loading="lazy"',
            $html,
        );

        foreach (self::FILES as $code => $file) {
            $html = str_replace('href="'.$file.'"', 'href="'.e(route('help', ['language' => $code])).'"', $html);
        }

        return $html;
    }

    /** The anchor GitHub gives a heading: lower case, punctuation dropped, spaces become hyphens. */
    public static function slug(string $headingHtml): string
    {
        $text = mb_strtolower(html_entity_decode(strip_tags($headingHtml), ENT_QUOTES | ENT_HTML5));
        $text = (string) preg_replace('/[^\p{L}\p{N}\s_-]/u', '', $text);

        return (string) preg_replace('/\s/u', '-', trim($text));
    }
}
