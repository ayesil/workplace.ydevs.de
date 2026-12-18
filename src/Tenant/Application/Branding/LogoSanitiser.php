<?php

declare(strict_types=1);

namespace App\Tenant\Application\Branding;

use DOMAttr;
use DOMDocument;
use DOMElement;
use finfo;

/**
 * Accepts PNG and SVG logos (S02-B03, S02-S04). The type comes from the file
 * content, never from the client. SVG is rebuilt from an allow-list: no
 * scripts, event handlers, styles, external references or foreignObject;
 * a document type (entities, XXE) rejects the file.
 */
final readonly class LogoSanitiser
{
    public const int MAX_BYTES = 204_800;

    public const int MAX_PIXELS = 1024;

    private const array SVG_ELEMENTS = [
        'svg', 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon', 'defs', 'lineargradient',
        'radialgradient', 'stop', 'title', 'desc', 'clippath', 'mask', 'symbol', 'use', 'text', 'tspan',
    ];

    /**
     * @return array{content: string, mime: 'image/png'|'image/svg+xml'}
     *
     * @throws BrandingProblem
     */
    public function sanitise(string $content): array
    {
        if (\strlen($content) > self::MAX_BYTES) {
            throw BrandingProblem::logoTooLarge();
        }

        $mime = new finfo(\FILEINFO_MIME_TYPE)->buffer($content);
        if ('image/png' === $mime) {
            $size = getimagesizefromstring($content);
            if (false === $size || \IMAGETYPE_PNG !== $size[2]) {
                throw BrandingProblem::invalidLogo();
            }
            if ($size[0] > self::MAX_PIXELS || $size[1] > self::MAX_PIXELS) {
                throw BrandingProblem::logoTooLarge();
            }

            return ['content' => $content, 'mime' => 'image/png'];
        }

        if (\in_array($mime, ['image/svg+xml', 'text/xml', 'application/xml', 'text/plain', 'text/html'], true)) {
            return ['content' => $this->svg($content), 'mime' => 'image/svg+xml'];
        }

        throw BrandingProblem::invalidLogo();
    }

    private function svg(string $content): string
    {
        if (1 === preg_match('/<!(DOCTYPE|ENTITY)/i', $content)) {
            throw BrandingProblem::invalidLogo();
        }

        $document = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($content, \LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->documentElement;
        if (!$loaded || !$root instanceof DOMElement || 'svg' !== strtolower($root->localName ?? '')) {
            throw BrandingProblem::invalidLogo();
        }

        $this->clean($root);
        $output = $document->saveXML($root);
        if (false === $output || '' === $output) {
            throw BrandingProblem::invalidLogo();
        }

        return $output;
    }

    private function clean(DOMElement $element): void
    {
        foreach (iterator_to_array($element->attributes ?? []) as $attribute) {
            if ($attribute instanceof DOMAttr && !$this->allowedAttribute($attribute)) {
                $element->removeAttributeNode($attribute);
            }
        }

        foreach (iterator_to_array($element->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                if (\in_array(strtolower($child->localName ?? ''), self::SVG_ELEMENTS, true)) {
                    $this->clean($child);
                } else {
                    $element->removeChild($child);
                }
            } elseif (\XML_PI_NODE === $child->nodeType || \XML_COMMENT_NODE === $child->nodeType || \XML_CDATA_SECTION_NODE === $child->nodeType) {
                $element->removeChild($child);
            }
        }
    }

    private function allowedAttribute(DOMAttr $attribute): bool
    {
        $name = strtolower($attribute->localName ?? '');
        $value = strtolower(trim($attribute->value));

        if (str_starts_with($name, 'on') || 'style' === $name || str_contains($value, 'javascript:') || str_contains($value, 'data:')) {
            return false;
        }
        if ('href' === $name) {
            return str_starts_with($value, '#');
        }

        return !str_contains($value, 'url(') || 1 === preg_match('/^url\(\s*#[\w-]+\s*\)$/', $value);
    }
}
