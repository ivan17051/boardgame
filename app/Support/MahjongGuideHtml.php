<?php

namespace App\Support;

class MahjongGuideHtml
{
    public static function clean(string $html): string
    {
        $document = new \DOMDocument();
        $document->loadHTML('<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>'.$html.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $body = $document->getElementsByTagName('body')->item(0);
        $allowed = explode(' ', 'div h2 h3 h4 p strong b em i small ul ol li table thead tbody tr th td br img a blockquote');

        foreach (iterator_to_array($body->getElementsByTagName('*')) as $element) {
            if (! in_array($element->tagName, $allowed, true)) {
                $element->parentNode->removeChild($element);
                continue;
            }

            foreach (iterator_to_array($element->attributes) as $attribute) {
                $keep = in_array($attribute->name, ['class', 'role', 'aria-label'], true)
                    || ($element->tagName === 'img' && in_array($attribute->name, ['alt', 'width', 'height', 'loading', 'decoding'], true))
                    || ($element->tagName === 'img' && $attribute->name === 'src'
                        && preg_match('~^/public/assets/img/mahjong/[\w-]+\.png$~D', $attribute->value))
                    || ($element->tagName === 'a' && $attribute->name === 'href'
                        && preg_match('~^https?://[^\s]+$~iD', $attribute->value));

                if (! $keep) {
                    $element->removeAttributeNode($attribute);
                }
            }

            if ($element->tagName === 'img' && $element->hasAttribute('src')) {
                $element->setAttribute('src', asset(ltrim($element->getAttribute('src'), '/')));
            }
        }

        $safe = '';
        foreach ($body->childNodes as $node) {
            $safe .= $document->saveHTML($node);
        }

        return $safe;
    }
}
