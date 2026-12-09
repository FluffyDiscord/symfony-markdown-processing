<?php

namespace FluffyDiscord\MarkdownProcessing\Converter;

use League\HTMLToMarkdown\Converter\LinkConverter;
use League\HTMLToMarkdown\ElementInterface;

class TextLinkConverter extends LinkConverter
{
    #[\Override]
    public function convert(ElementInterface $element): string
    {
        $linkText = trim($element->getValue());

        if ($linkText === '') {
            return '';
        }

        return parent::convert($element);
    }
}
