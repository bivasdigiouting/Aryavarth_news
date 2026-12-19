<?php

namespace App\Services\Media;

use DOMDocument;
use Illuminate\Validation\ValidationException;

class SvgSanitizer
{
    private const ALLOWED_ELEMENTS = [
        'svg', 'g', 'path', 'rect', 'circle', 'ellipse', 'line',
        'polyline', 'polygon', 'defs', 'lineargradient', 'radialgradient', 'stop',
        'clippath', 'mask', 'title', 'desc',
    ];

    private const ALLOWED_ATTRIBUTES = [
        'xmlns', 'viewBox', 'width', 'height', 'fill', 'stroke', 'stroke-width',
        'stroke-linecap', 'stroke-linejoin', 'opacity', 'fill-opacity', 'stroke-opacity',
        'transform', 'd', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry',
        'points', 'offset', 'stop-color', 'stop-opacity', 'gradientUnits',
        'gradientTransform', 'id', 'preserveAspectRatio',
    ];

    public function sanitize(string $svg): string
    {
        if (preg_match('/<!DOCTYPE|<!ENTITY/i', $svg) === 1) {
            throw ValidationException::withMessages([
                'image' => 'SVG files containing document type declarations are not allowed.',
            ]);
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $document->resolveExternals = false;
        $document->substituteEntities = false;
        $previousErrorSetting = libxml_use_internal_errors(true);

        try {
            $loaded = $document->loadXML($svg, LIBXML_NONET | LIBXML_NOBLANKS | LIBXML_COMPACT);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorSetting);
        }

        $root = $document->documentElement;

        if (! $loaded || $root === null || strtolower($root->localName) !== 'svg') {
            throw ValidationException::withMessages([
                'image' => 'The uploaded SVG is invalid.',
            ]);
        }

        if ($root->namespaceURI !== null && $root->namespaceURI !== 'http://www.w3.org/2000/svg') {
            throw ValidationException::withMessages([
                'image' => 'The uploaded SVG uses an unsupported namespace.',
            ]);
        }

        $elements = [];

        foreach ($document->getElementsByTagName('*') as $element) {
            $elements[] = $element;
        }

        foreach ($elements as $element) {
            if (! in_array(strtolower($element->localName), self::ALLOWED_ELEMENTS, true)) {
                $element->parentNode?->removeChild($element);

                continue;
            }

            $attributes = [];

            foreach ($element->attributes as $attribute) {
                $attributes[] = [$attribute->name, $attribute->value];
            }

            foreach ($attributes as [$name, $value]) {
                if (
                    ! in_array($name, self::ALLOWED_ATTRIBUTES, true)
                    || preg_match('/url\s*\(|javascript:|data:|https?:|file:/i', $value) === 1
                ) {
                    $element->removeAttribute($name);
                }
            }
        }

        $sanitized = $document->saveXML($root);

        if (! is_string($sanitized)) {
            throw ValidationException::withMessages([
                'image' => 'The uploaded SVG could not be sanitized.',
            ]);
        }

        return $sanitized;
    }
}
