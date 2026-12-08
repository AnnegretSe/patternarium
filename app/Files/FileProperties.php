<?php

namespace App\Files;

use App\Enums\ContentType;
use App\Enums\PaperFormat;

/**
 * Properties of one pattern file. "guessed" means the content type came from a
 * fallback rule instead of a keyword (GLOSSARY: Guessed).
 */
final readonly class FileProperties
{
    public function __construct(
        public ContentType $contentType,
        public PaperFormat $paperFormat,
        public bool $hasLayers,
        public bool $guessed,
    ) {}
}
