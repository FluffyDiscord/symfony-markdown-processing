<?php

namespace FluffyDiscord\MarkdownProcessing\Converter;

use League\HTMLToMarkdown\Converter\TextConverter;
use League\HTMLToMarkdown\ElementInterface;

class TextNodeConverter extends TextConverter
{
    private const string ESCAPED_PLAIN_AMPERSAND_PATTERN = '/&amp;(?![a-zA-Z][a-zA-Z0-9]*;|#[0-9]+;|#[xX][0-9a-fA-F]+;)/';

    private const string ESCAPED_PLAIN_LESS_THAN_PATTERN = '/&lt;(?![a-zA-Z\/!?])/';

    #[\Override]
    public function convert(ElementInterface $element): string
    {
        $escaped = str_replace(["\u{00A0}", '&#124;'], [' ', '\|'], parent::convert($element));
        $withAmpersands = preg_replace(self::ESCAPED_PLAIN_AMPERSAND_PATTERN, '&', $escaped) ?? $escaped;
        $withLessThans = preg_replace(self::ESCAPED_PLAIN_LESS_THAN_PATTERN, '<', $withAmpersands) ?? $withAmpersands;
        $markdown = $this->decodeGreaterThans($withLessThans);
        $startsContainer = $this->isContainerEdge($element, $element->getPreviousSibling());
        $endsContainer = $this->isContainerEdge($element, $element->getNextSibling());
        $markdown = $startsContainer ? ltrim($markdown, ' ') : $markdown;

        return $endsContainer ? rtrim($markdown, ' ') : $markdown;
    }

    private function decodeGreaterThans(string $markdown): string
    {
        $leadingSpaceLength = strspn($markdown, ' ');
        $isQuoteMarker = str_starts_with(substr($markdown, $leadingSpaceLength), '&gt;');
        $keptLength = $isQuoteMarker ? $leadingSpaceLength + strlen('&gt;') : 0;

        return substr($markdown, 0, $keptLength) . str_replace('&gt;', '>', substr($markdown, $keptLength));
    }

    private function isContainerEdge(ElementInterface $element, ?ElementInterface $neighbour): bool
    {
        $parent = $element->getParent();

        if ($parent === null) {
            return false;
        }

        $isTrimmedContainer = $parent->isBlock() || $parent->getTagName() === 'a';

        if (!$isTrimmedContainer) {
            return false;
        }

        if ($neighbour === null) {
            return true;
        }

        return $neighbour->getTagName() === 'br';
    }
}
