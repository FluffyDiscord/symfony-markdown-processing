<?php

namespace FluffyDiscord\MarkdownProcessing\Selector;

use FluffyDiscord\MarkdownProcessing\Converter\ImageMode;

enum StripSelectorPreset: string
{
    case Web = 'web';
    case Email = 'email';

    /**
     * @return list<string>
     */
    public function getSelectors(): array
    {
        return match ($this) {
            self::Web => ChromeSelectors::combine(ChromeSelectors::Tags, ChromeSelectors::Attributes),
            self::Email => EmailSelectors::combine(...EmailSelectors::cases()),
        };
    }

    public function getImageMode(): ImageMode
    {
        return match ($this) {
            self::Web => ImageMode::Drop,
            self::Email => ImageMode::Alt,
        };
    }
}
