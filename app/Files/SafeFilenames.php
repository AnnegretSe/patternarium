<?php

namespace App\Files;

use Illuminate\Contracts\Filesystem\Filesystem;

/**
 * Turns an uploaded file's name into a storage name: readable like the original,
 * but unable to leave its folder, and unique within it ("Schnitt (2).pdf").
 */
final class SafeFilenames
{
    public static function unique(Filesystem $disk, string $directory, string $originalName): string
    {
        $name = self::safe($originalName);
        $base = pathinfo($name, PATHINFO_FILENAME);
        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $suffix = $extension === '' ? '' : ".{$extension}";

        $candidate = $name;
        for ($i = 2; $disk->exists("{$directory}/{$candidate}"); $i++) {
            $candidate = "{$base} ({$i}){$suffix}";
        }

        return $candidate;
    }

    public static function safe(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F\/:*?"<>|]/u', '_', $name) ?? '';
        $name = ltrim($name, '.');

        return $name === '' ? 'file' : mb_substr($name, -200);
    }
}
