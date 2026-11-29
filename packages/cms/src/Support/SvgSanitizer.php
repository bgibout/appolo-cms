<?php

namespace Appolo\Cms\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use InvalidArgumentException;

/** Nettoie un SVG envoyé dans la médiathèque : scripts, objets étrangers, attributs d'événement et liens javascript retirés. */
class SvgSanitizer
{
    private const FORBIDDEN = ['script', 'foreignObject', 'iframe', 'embed', 'object', 'audio', 'video', 'handler', 'listener'];

    public static function clean(string $svg): string
    {
        if (preg_match('/<!DOCTYPE|<!ENTITY/i', $svg)) {
            throw new InvalidArgumentException('SVG refusé : déclaration DOCTYPE ou ENTITY.');
        }
        $doc = new DOMDocument;
        if (! @$doc->loadXML($svg, LIBXML_NONET) || $doc->documentElement?->localName !== 'svg') {
            throw new InvalidArgumentException('SVG illisible.');
        }
        $xpath = new DOMXPath($doc);
        foreach (self::FORBIDDEN as $tag) {
            foreach (iterator_to_array($xpath->query("//*[local-name()='$tag']")) as $node) {
                $node->parentNode?->removeChild($node);
            }
        }
        foreach (iterator_to_array($xpath->query('//*')) as $el) {
            /** @var DOMElement $el */
            foreach (iterator_to_array($el->attributes) as $attr) {
                $name = strtolower($attr->nodeName);
                $value = strtolower(preg_replace('/\s+/', '', $attr->nodeValue ?? ''));
                if (str_starts_with($name, 'on')
                    || (in_array($attr->localName, ['href', 'src'], true) && ! str_starts_with($value, '#') && ! str_starts_with($value, 'data:image/'))
                    || str_contains($value, 'javascript:')) {
                    $el->removeAttributeNode($attr);
                }
            }
        }

        return (string) $doc->saveXML($doc->documentElement);
    }

    /** @return array{0: ?int, 1: ?int} */
    public static function size(string $svg): array
    {
        $doc = new DOMDocument;
        @$doc->loadXML($svg, LIBXML_NONET);
        $root = $doc->documentElement;
        $w = (int) $root?->getAttribute('width');
        $h = (int) $root?->getAttribute('height');
        if ((! $w || ! $h) && preg_match('/^\s*[\d.-]+[\s,]+[\d.-]+[\s,]+([\d.]+)[\s,]+([\d.]+)/', (string) $root?->getAttribute('viewBox'), $m)) {
            [$w, $h] = [(int) round((float) $m[1]), (int) round((float) $m[2])];
        }

        return [$w ?: null, $h ?: null];
    }
}
