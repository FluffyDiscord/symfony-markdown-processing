<?php

namespace FluffyDiscord\MarkdownProcessing\Converter;

use League\HTMLToMarkdown\Converter\ListItemConverter as BaseListItemConverter;
use League\HTMLToMarkdown\ElementInterface;

/**
 * @invariant The base converter indents an item's further lines by 4 spaces, past the 2 of "- ": code there gains
 *            spaces and a list nested first in an item swallows the next one. Lines start at the marker's end instead.
 */
class ListItemConverter extends BaseListItemConverter
{
    #[\Override]
    public function convert(ElementInterface $element): string
    {
        $markdown = parent::convert($element);
        $markerMatch = [];
        $hasMarker = preg_match('/^\n?(?:[-*+]|\d+\.) /', $markdown, $markerMatch) === 1;

        if (!$hasMarker) {
            return $markdown;
        }

        $markerWidth = strlen(ltrim($markerMatch[0], "\n"));

        if ($markerWidth >= 4) {
            return $markdown;
        }

        return str_replace("\n    ", "\n" . str_repeat(' ', $markerWidth), $markdown);
    }
}
