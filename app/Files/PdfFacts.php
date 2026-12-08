<?php

namespace App\Files;

use App\Enums\PaperFormat;

/** What a PDF itself tells about its paper format and layers (PdfInspector). */
final readonly class PdfFacts
{
    public function __construct(
        public ?PaperFormat $paperFormat,
        public bool $hasSizeLayers,
    ) {}

    /** @return array{paper_format: ?string, has_size_layers: bool} */
    public function toArray(): array
    {
        return ['paper_format' => $this->paperFormat?->value, 'has_size_layers' => $this->hasSizeLayers];
    }

    public static function fromArray(array $data): self
    {
        return new self(PaperFormat::tryFrom((string) ($data['paper_format'] ?? '')), (bool) ($data['has_size_layers'] ?? false));
    }
}
