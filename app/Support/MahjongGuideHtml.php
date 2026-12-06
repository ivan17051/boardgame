<?php

namespace App\Support;

use App\Models\MahjongRuleset;
use Illuminate\Validation\ValidationException;

class MahjongGuideHtml
{
    public const POINTS_BLOCK = '<div data-guide-points="1" contenteditable="false">Tabel poin otomatis</div>';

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
        $groups['Naga'] = ['Haku' => 'Naga putih', 'Hatsu' => 'Naga hijau', 'Chun' => 'Naga merah'];

        return $groups;
    }

    public static function tileCode(string $tile): string
    {
        $suit = ['Man' => 'm', 'Pin' => 'p', 'Sou' => 's'][substr($tile, 0, 3)] ?? null;

        return $suit ? substr($tile, 3).$suit : strtolower($tile === 'Haku-ornate' ? 'Haku' : $tile);
    }

    public static function clean(string $html, bool $renderAssetUrls = true, ?MahjongRuleset $ruleset = null): string
    {
        $document = new \DOMDocument();
        $document->loadHTML('<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>'.$html.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $body = $document->getElementsByTagName('body')->item(0);
        $allowed = explode(' ', 'div span h2 h3 h4 p strong b em i small ul ol li table thead tbody tr th td br img a blockquote');
        $tiles = array_merge(...array_values(self::tileGroups())) + ['Haku-ornate' => 'Naga putih'];

        foreach (iterator_to_array($body->getElementsByTagName('*')) as $element) {
            if ($element->tagName === 'img') {
                self::normalizeTile($element, $tiles, $renderAssetUrls);
                continue;
            }

            if (! in_array($element->tagName, $allowed, true)) {
                $element->parentNode->removeChild($element);
                continue;
            }

            foreach (iterator_to_array($element->attributes) as $attribute) {
                $keep = in_array($attribute->name, ['class', 'role', 'aria-label'], true)
                    || ($element->tagName === 'div' && in_array($attribute->name, ['data-guide-points', 'data-guide-score'], true))
                    || ($element->tagName === 'a' && $attribute->name === 'href'
                        && preg_match('~^https?://[^\s]+$~iD', $attribute->value));

                if (! $keep) {
                    $element->removeAttributeNode($attribute);
                }
            }
        }

        foreach (iterator_to_array($body->getElementsByTagName('div')) as $element) {
            if ($element->getAttribute('data-guide-points') === '1') {
                $marker = $document->createElement('div', 'Tabel poin otomatis');
                $marker->setAttribute('data-guide-points', '1');
                $marker->setAttribute('contenteditable', 'false');
                $element->parentNode->replaceChild($marker, $element);
            } elseif ($ruleset && $element->hasAttribute('data-guide-score')) {
                self::appendScore($element, $ruleset);
            }
        }

        $safe = '';
        foreach ($body->childNodes as $node) {
            $safe .= $document->saveHTML($node);
        }

        return $safe;
    }

    private static function appendScore(\DOMElement $example, MahjongRuleset $ruleset): void
    {
        $document = $example->ownerDocument;
        $xpath = new \DOMXPath($document);
        $groups = [];
        foreach ($xpath->query('./div[contains(concat(" ", normalize-space(@class), " "), " guide-winning-hand ")]/div', $example) as $group) {
            $tiles = [];
            foreach ($xpath->query('./img[@data-mahjong-tile]', $group) as $tile) {
                $tiles[] = self::tileCode($tile->getAttribute('data-mahjong-tile'));
            }
            $groups[] = implode(' ', $tiles);
        }

        $context = json_decode($example->getAttribute('data-guide-score'), true);
        $context = is_array($context) ? $context : [];
        $context['tiles'] = implode(', ', $groups);

        try {
            $input = MahjongHandCalculator::validateInput($context);
            $score = MahjongHandCalculator::score($ruleset, $input);
            $line = $score['summary'];
        } catch (ValidationException $exception) {
            $line = 'Poin contoh tidak dapat dihitung.';
        }

        $paragraph = $document->createElement('p');
        $paragraph->setAttribute('class', 'example-score mb-0');
        $paragraph->appendChild($document->createTextNode($line));
        $example->appendChild($paragraph);
    }

    private static function normalizeTile(\DOMElement $element, array $tiles, bool $renderAssetUrls): void
    {
        $tile = $element->getAttribute('data-mahjong-tile');
        if ($tile === '') {
            $pattern = '~^/'.preg_quote(self::TILE_DIRECTORY, '~').'([\w-]+)\.png$~D';
            preg_match($pattern, $element->getAttribute('src'), $matches);
            $tile = $matches[1] ?? '';
        }

        if (! isset($tiles[$tile])) {
            $element->parentNode->removeChild($element);

            return;
        }

        foreach (iterator_to_array($element->attributes) as $attribute) {
            $element->removeAttributeNode($attribute);
        }

        $path = self::TILE_DIRECTORY.$tile.'.png';
        $element->setAttribute('data-mahjong-tile', $tile);
        $element->setAttribute('class', 'guide-tile');
        $element->setAttribute('src', $renderAssetUrls ? asset($path) : '/'.$path);
        $element->setAttribute('alt', $tiles[$tile]);
        $element->setAttribute('width', '300');
        $element->setAttribute('height', '400');
        $element->setAttribute('loading', 'lazy');
        $element->setAttribute('decoding', 'async');
    }
}
