<?php

namespace App\Support\Ppdb;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

class RichTextContent
{
    protected const ALLOWED_TAGS = '<p><br><h2><h3><h4><strong><b><em><i><u><s><ul><ol><li><a><blockquote><table><thead><tbody><tr><th><td>';

    /**
     * @var array<int, string>
     */
    protected const ALLOWED_ELEMENT_NAMES = [
        'p',
        'br',
        'h2',
        'h3',
        'h4',
        'strong',
        'b',
        'em',
        'i',
        'u',
        's',
        'ul',
        'ol',
        'li',
        'a',
        'blockquote',
        'table',
        'thead',
        'tbody',
        'tr',
        'th',
        'td',
    ];

    public static function fromEditor(?string $content): string
    {
        return self::clean((string) $content);
    }

    public static function forEditor(?string $content): string
    {
        return self::render($content);
    }

    public static function render(?string $content): string
    {
        $content = trim((string) $content);

        if ($content === '') {
            return '';
        }

        if (! self::containsHtml($content)) {
            return self::plainTextToHtml($content);
        }

        return self::clean($content);
    }

    public static function isBlank(?string $content): bool
    {
        $text = html_entity_decode(strip_tags(self::render($content)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text ?? '');

        return trim((string) $text) === '';
    }

    public static function clean(?string $content): string
    {
        $html = trim((string) $content);

        if ($html === '') {
            return '';
        }

        $html = self::normalizeEditorMarkup($html);
        $html = strip_tags($html, self::ALLOWED_TAGS);

        if (trim($html) === '') {
            return '';
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="UTF-8"><!DOCTYPE html><html><body><div id="rich-content-root">'.$html.'</div></body></html>',
            LIBXML_HTML_NODEFDTD,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = (new DOMXPath($dom))->query('//*[@id="rich-content-root"]')->item(0);

        if (! $root instanceof DOMElement) {
            return '';
        }

        foreach (iterator_to_array($root->getElementsByTagName('*')) as $element) {
            if (! $element instanceof DOMElement) {
                continue;
            }

            self::sanitizeElement($element);
        }

        return trim(self::innerHtml($root));
    }

    protected static function containsHtml(string $content): bool
    {
        return $content !== strip_tags($content);
    }

    protected static function normalizeEditorMarkup(string $html): string
    {
        $html = preg_replace('/<(script|style|iframe|object|embed|svg|math|form)\b[^>]*>.*?<\/\1>/is', '', $html) ?? $html;
        $html = preg_replace('/<(script|style|iframe|object|embed|svg|math|form)\b[^>]*\/?>/is', '', $html) ?? $html;
        $html = preg_replace('/<(\/?)div\b[^>]*>/i', '<$1p>', $html) ?? $html;
        $html = preg_replace('/<span\b[^>]*>/i', '', $html) ?? $html;
        $html = str_ireplace('</span>', '', $html);

        return $html;
    }

    protected static function sanitizeElement(DOMElement $element): void
    {
        if (! in_array(strtolower($element->tagName), self::ALLOWED_ELEMENT_NAMES, true)) {
            return;
        }

        $tagName = strtolower($element->tagName);
        $href = $tagName === 'a' ? trim($element->getAttribute('href')) : '';

        while ($element->attributes->length > 0) {
            $attribute = $element->attributes->item(0);

            if (! $attribute) {
                break;
            }

            $element->removeAttribute($attribute->name);
        }

        if ($tagName === 'a' && $href !== '' && self::safeHref($href)) {
            $element->setAttribute('href', $href);
            $element->setAttribute('rel', 'noopener noreferrer');

            if (preg_match('/^https?:\/\//i', $href) === 1) {
                $element->setAttribute('target', '_blank');
            }
        }
    }

    protected static function safeHref(string $href): bool
    {
        if (str_starts_with($href, '#') || str_starts_with($href, '/')) {
            return true;
        }

        $scheme = parse_url($href, PHP_URL_SCHEME);

        if ($scheme === null) {
            return preg_match('/^[A-Za-z][A-Za-z0-9+.-]*:/', $href) !== 1;
        }

        return in_array(strtolower($scheme), ['http', 'https', 'mailto', 'tel'], true);
    }

    protected static function plainTextToHtml(string $content): string
    {
        $normalized = trim(str_replace(["\r\n", "\r"], "\n", $content));
        $paragraphs = preg_split("/\n{2,}/", $normalized) ?: [];

        return collect($paragraphs)
            ->map(function (string $paragraph): string {
                $lines = array_map('trim', explode("\n", trim($paragraph)));
                $lines = array_filter($lines, fn (string $line): bool => $line !== '');

                return '<p>'.implode('<br>', array_map(fn (string $line): string => e($line), $lines)).'</p>';
            })
            ->filter(fn (string $paragraph): bool => $paragraph !== '<p></p>')
            ->implode('');
    }

    protected static function innerHtml(DOMNode $node): string
    {
        $html = '';

        foreach ($node->childNodes as $child) {
            $html .= $node->ownerDocument?->saveHTML($child) ?? '';
        }

        return $html;
    }
}
