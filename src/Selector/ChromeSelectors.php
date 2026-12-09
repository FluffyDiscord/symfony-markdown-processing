<?php

namespace FluffyDiscord\MarkdownProcessing\Selector;

enum ChromeSelectors
{
    use SelectorGroupTrait;

    case Tags;
    case Attributes;
    case Layout;
    case Navigation;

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
                'noscript',
                'iframe',
                'svg',
                'form',
                'nav',
                'header',
                'footer',
                'aside',
                'template',
                'button',
                'select',
            ],
            self::Attributes => [
                '[hidden]',
                '[aria-hidden="true"]',
                '[role="navigation"]',
                '[role="banner"]',
                '[role="contentinfo"]',
                '[role="search"]',
                '[class*="cookie"]',
                '[class*="breadcrumb"]',
                '[id*="cookie"]',
            ],
            self::Layout => [
                '[class*="header"]',
                '[class*="footer"]',
                '[class*="menu"]',
                '[class*="navbar"]',
                '[class*="navigation"]',
                '[class*="banner"]',
                '[class*="newsletter"]',
                '[class*="social"]',
                '[class*="sidebar"]',
                '[class*="marquee"]',
                '[class*="ticker"]',
                '[id*="header"]',
                '[id*="footer"]',
                '[id*="menu"]',
                '[id*="sidebar"]',
            ],
            self::Navigation => [
                'header',
                'footer',
                'nav',
                '[role="navigation"]',
                '[role="banner"]',
                '[role="contentinfo"]',
            ],
        };
    }
}
