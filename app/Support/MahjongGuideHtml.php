<?php

namespace App\Support;

class MahjongGuideHtml
{
    public const TILE_DIRECTORY = 'public/assets/img/mahjong/';

    public static function tileGroups(): array
    {
        $groups = [];
        foreach (['Man' => 'Karakter', 'Pin' => 'Lingkaran', 'Sou' => 'Bambu'] as $prefix => $suit) {
            foreach (range(1, 9) as $number) {
                $groups[$suit][$prefix.$number] = $number.' '.$suit;
            }
        }

        $groups['Angin'] = ['Ton' => 'Timur', 'Nan' => 'Selatan', 'Shaa' => 'Barat', 'Pei' => 'Utara'];
        $groups['Naga'] = ['Haku-ornate' => 'Naga putih', 'Hatsu' => 'Naga hijau', 'Chun' => 'Naga merah'];

        return $groups;
    }

    public static function canonicalTile(string $tile): string
    {
        return $tile === 'Haku' ? 'Haku-ornate' : $tile;
    }

    public static function tileCode(string $tile): string
    {
        $suit = ['Man' => 'm', 'Pin' => 'p', 'Sou' => 's'][substr($tile, 0, 3)] ?? null;

        return $suit ? substr($tile, 3).$suit : strtolower($tile === 'Haku-ornate' ? 'Haku' : $tile);
    }

    public static function tiles(): array
    {
        return array_merge(...array_values(self::tileGroups()));
    }

    public static function textHtml(string $text, bool $rich): string
    {
        if (! $rich) {
            return $text === '' ? '' : '<p>'.nl2br(e($text), false).'</p>';
        }

        $document = new \DOMDocument();
        $document->loadHTML('<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>'.$text.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $body = $document->getElementsByTagName('body')->item(0);
        foreach (iterator_to_array($body->getElementsByTagName('*')) as $element) {
            if (! in_array($element->tagName, ['p', 'br', 'h4', 'h5', 'h6', 'blockquote', 'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'sub', 'sup', 'ul', 'ol', 'li', 'a'], true)) {
                $element->parentNode->removeChild($element);
                continue;
            }

            foreach (iterator_to_array($element->attributes) as $attribute) {
                $safeLink = $element->tagName === 'a' && $attribute->name === 'href'
                    && preg_match('~\Ahttps?://[^\s\x00-\x1f\x7f]+\z~i', $attribute->value);
                if (! $safeLink) {
                    $element->removeAttributeNode($attribute);
                }
            }
        }

        if (! preg_match('/\S/u', str_replace("\u{00A0}", '', $body->textContent))) {
            return '';
        }

        $html = '';
        foreach ($body->childNodes as $node) {
            if (! $node instanceof \DOMComment) {
                $html .= $document->saveHTML($node);
            }
        }

        return $html;
    }

    public static function import(string $html): array
    {
        $document = new \DOMDocument();
        $document->loadHTML('<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>'.$html.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $examples = [];
        $lines = [];
        self::readChildren($xpath->query('/html/body')->item(0), $xpath, $lines, $examples);

        return [
            'intro' => array_shift($lines) ?? '',
            'instructions' => implode("\n\n", $lines),
            'examples' => $examples,
        ];
    }

    private static function readChildren(\DOMElement $parent, \DOMXPath $xpath, array &$lines, array &$examples): void
    {
        $tiles = self::tiles();
        foreach ($parent->childNodes as $element) {
            if ($element instanceof \DOMText) {
                if (trim($element->textContent) !== '') {
                    $lines[] = trim($element->textContent);
                }
                continue;
            }

            if (! $element instanceof \DOMElement || in_array($element->tagName, ['script', 'style', 'template'], true)) {
                continue;
            }

            $class = ' '.preg_replace('/\s+/', ' ', trim($element->getAttribute('class'))).' ';
            if (strpos($class, ' guide-example ') !== false || strpos($class, ' guide-meld ') !== false
                || $element->hasAttribute('data-guide-score')) {
                $caption = self::text($xpath->query('./h2|./h3|./h4|./p[not(contains(@class, "example-score"))]|./span', $element));
                $hands = iterator_to_array($xpath->query('.//div[contains(concat(" ", normalize-space(@class), " "), " guide-winning-hand ")]', $element));
                foreach ($hands ?: [$element] as $hand) {
                    $groups = [];
                    $rows = iterator_to_array($xpath->query('.//div[contains(concat(" ", normalize-space(@class), " "), " guide-tiles ")]', $hand));
                    foreach ($rows ?: [$hand] as $row) {
                        $group = [];
                        foreach ($xpath->query('.//img', $row) as $image) {
                            $tile = self::legacyTile($image);
                            if (isset($tiles[$tile])) {
                                $group[] = $tile;
                            }
                        }
                        $groups = array_merge($groups, array_chunk($group, 4));
                    }
                    if ($groups) {
                        $context = self::legacyScore($element, $xpath);
                        $label = count($hands) > 1 ? trim($hand->getAttribute('aria-label')) : '';
                        $examples[] = ['caption' => implode("\n", array_filter([$caption, $label])), 'groups' => $groups,
                            'score' => is_array($context) ? $context : null];
                    }
                }
                continue;
            }

            if ($element->tagName === 'img') {
                $tile = self::legacyTile($element);
                if (isset($tiles[$tile])) {
                    $examples[] = ['caption' => $element->getAttribute('alt'), 'groups' => [[$tile]], 'score' => null];
                }
                continue;
            }

            if ($element->tagName === 'ul'
                && trim($xpath->evaluate('string(preceding-sibling::*[1][self::h3])', $element)) === 'Pembayaran saat menang') {
                continue;
            }

            if ($element->tagName === 'table') {
                $heading = trim($xpath->evaluate('string(preceding::h3[1])', $element));
                if ($heading === 'Nilai set') {
                    continue;
                }
                foreach ($xpath->query('.//tr', $element) as $row) {
                    $cells = $xpath->query('./th|./td', $row);
                    if ($heading === 'Bonus pola khusus' && $cells->length === 3) {
                        if ($cells->item(0)->tagName === 'td') {
                            $lines[] = trim($cells->item(0)->textContent).': '.trim($cells->item(2)->textContent);
                        }
                    } else {
                        $lines[] = self::text($cells, ' | ');
                    }
                }
                continue;
            }

            if (in_array($element->tagName, ['p', 'h2', 'h3', 'h4', 'li', 'blockquote'], true)
                && $element->getElementsByTagName('img')->length === 0) {
                $text = trim(preg_replace('/\s+/u', ' ', $element->textContent));
                $text = preg_replace('/\b1 base point\b/', 'nilai dasar', $text);
                if ($text !== '') {
                    $lines[] = $element->tagName === 'li' ? '- '.$text : $text;
                }
                continue;
            }

            self::readChildren($element, $xpath, $lines, $examples);
        }
    }

    private static function text(\DOMNodeList $nodes, string $separator = "\n"): string
    {
        return implode($separator, array_map(function ($node) {
            return trim(preg_replace('/\s+/u', ' ', $node->textContent));
        }, iterator_to_array($nodes)));
    }

    private static function legacyScore(\DOMElement $example, \DOMXPath $xpath): ?array
    {
        $score = json_decode($example->getAttribute('data-guide-score'), true);
        if (is_array($score)) {
            return $score;
        }

        $heading = trim($xpath->evaluate('string(./h4[1])', $example));
        $scoreLine = $xpath->query('./p[contains(@class, "example-score")]', $example)->item(0);
        if ($scoreLine && in_array($heading, ['Ron / Hu', 'Tsumo / Zi Mo'], true)) {
            $ron = $heading === 'Ron / Hu';

            return ['method' => $ron ? 'ron' : 'tsumo', 'winner' => 1, 'discarder' => 2, 'closed' => ! $ron, 'flowers' => []];
        }

        return null;
    }

    private static function legacyTile(\DOMElement $image): string
    {
        if ($image->hasAttribute('data-mahjong-tile')) {
            return self::canonicalTile($image->getAttribute('data-mahjong-tile'));
        }

        preg_match('~(?:^|/)public/assets/img/mahjong/([\w-]+)\.png~', $image->getAttribute('src'), $match);

        return self::canonicalTile($match[1] ?? '');
    }
}
