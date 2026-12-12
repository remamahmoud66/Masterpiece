<?php

namespace App\Support;

/**
 * A drawing the AI made for a card (e.g. "a red teddy bear"), kept only if it is pure shapes.
 *
 * The AI answers with SVG markup. Before it is stored or shown anywhere it is rebuilt from scratch:
 * only plain shape elements and plain presentation attributes survive, every value is checked
 * (colours, numbers, path data, simple transforms). No scripts, links, styles, text, images or
 * event handlers can get through, because nothing that is not on the list is ever copied.
 */
class SvgDrawing
{
    private const ELEMENTS = ['g', 'circle', 'ellipse', 'rect', 'path', 'polygon', 'polyline', 'line'];

    private const NUMBER_ATTRS = ['cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'width', 'height', 'x1', 'y1', 'x2', 'y2', 'stroke-width', 'opacity', 'fill-opacity', 'stroke-opacity'];

    private const MAX_NODES = 160;

    /** Returns clean SVG shape markup (no <svg> wrapper), or null if nothing usable is left. */
    public static function clean(?string $markup): ?string
    {
        if (! is_string($markup) || trim($markup) === '' || strlen($markup) > 40000) {
            return null;
        }

        $markup = preg_replace('/<\?xml.*?\?>|<!DOCTYPE.*?>|<!--.*?-->/is', '', $markup);
        if (! str_contains($markup, '<svg')) {
            $markup = '<svg xmlns="http://www.w3.org/2000/svg">' . $markup . '</svg>';
        }

        $doc = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $doc->loadXML($markup, LIBXML_NONET);   // no network, no entity expansion
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (! $loaded || ! $doc->documentElement) {
            return null;
        }

        $count = 0;
        $out = '';
        foreach ($doc->documentElement->childNodes as $child) {
            $out .= self::node($child, $count, 0);
        }

        return $count >= 3 ? $out : null;   // a "drawing" of one or two shapes is not worth showing
    }

    private static function node(\DOMNode $node, int &$count, int $depth): string
    {
        if (! $node instanceof \DOMElement || $depth > 6 || $count >= self::MAX_NODES) {
            return '';
        }
        $name = strtolower($node->localName);
        if (! in_array($name, self::ELEMENTS, true)) {
            return '';
        }
        $count++;

        $attrs = '';
        foreach ($node->attributes as $attr) {
            $key = strtolower($attr->name);
            $value = trim($attr->value);
            $safe = self::attribute($key, $value);
            if ($safe !== null) {
                $attrs .= ' ' . $key . '="' . $safe . '"';
            }
        }

        $inner = '';
        if ($name === 'g') {
            foreach ($node->childNodes as $child) {
                $inner .= self::node($child, $count, $depth + 1);
            }

            return '<g' . $attrs . '>' . $inner . '</g>';
        }

        return '<' . $name . $attrs . '/>';
    }

    private static function attribute(string $key, string $value): ?string
    {
        if (in_array($key, self::NUMBER_ATTRS, true)) {
            return preg_match('/^-?\d{1,5}(\.\d{1,4})?%?$/', $value) ? $value : null;
        }

        return match ($key) {
            'fill', 'stroke' => self::colour($value),
            'stroke-linecap' => in_array($value, ['butt', 'round', 'square'], true) ? $value : null,
            'stroke-linejoin' => in_array($value, ['miter', 'round', 'bevel'], true) ? $value : null,
            'fill-rule' => in_array($value, ['nonzero', 'evenodd'], true) ? $value : null,
            // path data: commands and numbers only
            'd' => strlen($value) <= 6000 && preg_match('/^[MmLlHhVvCcSsQqTtAaZz0-9eE.,\-\s]+$/', $value) ? $value : null,
            'points' => strlen($value) <= 3000 && preg_match('/^[0-9.,\-\s]+$/', $value) ? $value : null,
            // transforms: translate / rotate / scale with numbers only
            'transform' => preg_match('/^((translate|rotate|scale)\(\s*-?[\d.]+(\s*[, ]\s*-?[\d.]+){0,2}\s*\)\s*)+$/', $value) ? $value : null,
            default => null,
        };
    }

    private static function colour(string $value): ?string
    {
        if (preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $value) || in_array(strtolower($value), ['none', 'white', 'black'], true)) {
            return $value;
        }

        return null;
    }
}
