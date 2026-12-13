<?php

namespace App\Files;

use App\Enums\ContentType;
use App\Enums\PaperFormat;

/**
 * Properties of one pattern file. "guessed" means the content type came from a
 * fallback rule instead of a keyword (GLOSSARY: Guessed). The language is optional
 * and never makes a file "guessed".
 */
final readonly class FileProperties
{
    public function __construct(
        public ContentType $contentType,
        public PaperFormat $paperFormat,
        public bool $hasLayers,
        public bool $guessed,
        // Release 4: language code (de, en …) or null when unknown.
        public ?string $language = null,
    ) {}
}
