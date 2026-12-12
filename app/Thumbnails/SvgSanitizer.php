<?php

namespace App\Thumbnails;

use DOMAttr;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use RuntimeException;

/**
 * Makes an uploaded SVG safe to render (release 3, ticket 04). The renderer must never
 * fetch or read anything and never run anything, so only a copy is rendered that keeps
 * nothing but drawing: no scripts, no foreignObject, no event handlers, no DOCTYPE or
 * entities, no stylesheets or references that leave the document. What stays are local
 * fragments ("#id") and embedded raster images (data: PNG, JPEG, GIF, WebP whose bytes
 * really are one of those). The stored file is never changed.
 */
final class SvgSanitizer
{
    /** Elements removed with everything inside them. */
    private const DROPPED_ELEMENTS = [
        'script', 'foreignobject', 'iframe', 'embed', 'object', 'audio', 'video', 'canvas',
        'handler', 'listener', 'set', 'animate', 'animatemotion', 'animatetransform', 'animatecolor',
        'discard', 'font-face-uri', 'color-profile',
    ];

    /** Attributes that point somewhere; any namespace (href, xlink:href). */
    private const LINK_ATTRIBUTES = ['href', 'src'];

    /** Embedded images: declared type and the magic bytes they must start with. */
    private const DATA_IMAGES = [
        'png' => "\x89PNG\r\n\x1a\n",
        'jpeg' => "\xFF\xD8\xFF",
        'jpg' => "\xFF\xD8\xFF",
        'gif' => 'GIF8',
        'webp' => 'RIFF',
    ];

    /** CSS length units in px (SVG user units). */
    private const UNITS = ['' => 1.0, 'px' => 1.0, 'pt' => 4 / 3, 'pc' => 16.0, 'mm' => 96 / 25.4, 'cm' => 96 / 2.54, 'in' => 96.0];

    /**
     * @param  int|null  $longSide  if given, the root is scaled so that its longer side has this many pixels
     *
     * @throws RuntimeException if the file is not an SVG document
     */
    public function sanitize(string $svg, ?int $longSide = null): string
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            // No LIBXML_NOENT / LIBXML_DTDLOAD: entities stay unexpanded and nothing is loaded.
            $loaded = $svg !== '' && $document->loadXML($svg, LIBXML_NONET | LIBXML_NOCDATA);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $root = $document->documentElement;
        if (! $loaded || $root === null || strtolower($root->localName) !== 'svg') {
            throw new RuntimeException('Not an SVG document.');
        }

        // DOCTYPE (with its entities) and processing instructions such as xml-stylesheet.
        foreach (iterator_to_array($document->childNodes) as $node) {
            if ($node !== $root) {
                $document->removeChild($node);
            }
        }

        $this->clean($root);

        if ($longSide !== null) {
            $this->fitRoot($root, $longSide);
        }

        return (string) $document->saveXML($root);
    }

    private function clean(DOMElement $root): void
    {
        $xpath = new DOMXPath($root->ownerDocument);

        foreach (iterator_to_array($xpath->query('descendant::processing-instruction()', $root)) as $node) {
            $node->parentNode?->removeChild($node);
        }
        // Entity references left over from an internal DTD subset.
        $this->removeEntityReferences($root);

        /** @var list<DOMElement> $elements */
        $elements = iterator_to_array($xpath->query('descendant-or-self::*', $root));
        foreach ($elements as $element) {
            if ($element->parentNode === null) {
                continue; // inside an element removed before
            }
            $name = strtolower($element->localName);
            if (in_array($name, self::DROPPED_ELEMENTS, true)) {
                $element->parentNode->removeChild($element);

                continue;
            }

            if ($name === 'style') {
                $element->textContent = $this->cleanCss($element->textContent);
            }

            foreach (iterator_to_array($element->attributes) as $attribute) {
                /** @var DOMAttr $attribute */
                $this->cleanAttribute($element, $attribute);
            }

            // An image or filter image without a usable source draws nothing anyway.
            if (in_array($name, ['image', 'feimage'], true) && ! $this->hasLink($element)) {
                $element->parentNode->removeChild($element);
            }
        }
    }

    private function removeEntityReferences(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_ENTITY_REF_NODE) {
                $node->removeChild($child);
            } elseif ($child->hasChildNodes()) {
                $this->removeEntityReferences($child);
            }
        }
    }

    private function cleanAttribute(DOMElement $element, DOMAttr $attribute): void
    {
        $name = strtolower($attribute->localName);
        $value = $attribute->value;

        $drop = str_starts_with($name, 'on')               // event handlers
            || $name === 'base'                            // xml:base
            || (in_array($name, self::LINK_ATTRIBUTES, true) && ! $this->isSafeLink($value));

        if ($drop) {
            $element->removeAttributeNode($attribute);

            return;
        }

        if ($name === 'style' || str_contains(strtolower($value), 'url(') || str_contains($value, '@import')) {
            $attribute->value = $this->cleanCss($value);
        }
    }

    private function hasLink(DOMElement $element): bool
    {
        foreach ($element->attributes as $attribute) {
            if (in_array(strtolower($attribute->localName), self::LINK_ATTRIBUTES, true)) {
                return true;
            }
        }

        return false;
    }

    /** A fragment of this document, or an embedded raster image of a known type. */
    private function isSafeLink(string $value): bool
    {
        $value = trim($value);
        if (str_starts_with($value, '#')) {
            return true;
        }

        if (preg_match('#^data:image/(png|jpe?g|gif|webp);base64,([A-Za-z0-9+/=\s]+)$#i', $value, $match) !== 1) {
            return false;
        }
        $bytes = base64_decode(preg_replace('/\s+/', '', $match[2]) ?? '', true);

        return $bytes !== false && str_starts_with($bytes, self::DATA_IMAGES[strtolower($match[1])]);
    }

    /** Removes @import rules and every url() that is not a local fragment. */
    private function cleanCss(string $css): string
    {
        $css = (string) preg_replace('/@import\b[^;]*;?/i', '', $css);
        // Escapes could hide "url(" or a scheme; none are needed for drawing.
        $css = str_replace('\\', '', $css);

        return (string) preg_replace_callback(
            '/url\(\s*([\'"]?)(.*?)\1\s*\)/is',
            fn (array $match) => str_starts_with(trim($match[2]), '#') ? 'url(#'.ltrim(trim($match[2]), '#').')' : 'none',
            $css,
        );
    }

    /**
     * Renders at the size of the thumbnail instead of the declared size (which may be
     * huge, or tiny): the viewBox keeps the drawing, width and height set the pixels.
     */
    private function fitRoot(DOMElement $root, int $longSide): void
    {
        $viewBox = preg_split('/[\s,]+/', trim($root->getAttribute('viewBox')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($viewBox) === 4 && is_numeric($viewBox[2]) && is_numeric($viewBox[3])) {
            [$width, $height] = [(float) $viewBox[2], (float) $viewBox[3]];
        } else {
            $width = $this->length($root->getAttribute('width'));
            $height = $this->length($root->getAttribute('height'));
            if ($width === null || $height === null) {
                return; // nothing to scale by; the renderer's default size applies
            }
            $root->setAttribute('viewBox', "0 0 {$width} {$height}");
        }
        if ($width <= 0 || $height <= 0) {
            return;
        }

        $scale = $longSide / max($width, $height);
        $root->setAttribute('width', (string) max(1, (int) round($width * $scale)));
        $root->setAttribute('height', (string) max(1, (int) round($height * $scale)));
    }

    private function length(string $value): ?float
    {
        if (preg_match('/^\s*([0-9]*\.?[0-9]+(?:e[+-]?[0-9]+)?)\s*(px|pt|pc|mm|cm|in)?\s*$/i', $value, $match) !== 1) {
            return null;
        }

        return (float) $match[1] * self::UNITS[strtolower($match[2] ?? '')];
    }
}
