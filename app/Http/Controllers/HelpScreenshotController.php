<?php

namespace App\Http\Controllers;

use App\Help\UserGuide;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Serves the screenshots of the user guide from docs/screenshots (release 4.1, ticket 02). */
class HelpScreenshotController
{
    public function __invoke(string $language, string $file): BinaryFileResponse
    {
        $path = UserGuide::screenshotPath($language, $file);
        abort_if($path === null, 404);

        return response()->file($path, [
            'Content-Type' => 'image/png',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
