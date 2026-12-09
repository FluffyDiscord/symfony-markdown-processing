<?php

namespace FluffyDiscord\MarkdownProcessing\Selector;

enum EmailSelectors
{
    use SelectorGroupTrait;

    case Tags;
    case Preheaders;
    case TrackingPixels;

    /**
     * @return list<string>
     */
    #[\Override]
    public function getSelectors(): array
    {
        return match ($this) {
            self::Tags => [
                'script',
                'style',
                'head',
            ],
            self::Preheaders => [
                '[style*="display:none"]',
                '[style*="display: none"]',
                '.preheader',
            ],
            self::TrackingPixels => [
                'img[width="1"]',
                'img[height="1"]',
            ],
        };
    }
}
