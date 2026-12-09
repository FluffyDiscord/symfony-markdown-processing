<?php

namespace FluffyDiscord\MarkdownProcessing\Converter;

use FluffyDiscord\MarkdownProcessing\Markdown\MarkdownCleaner;
use League\HTMLToMarkdown\Converter\TableConverter;
use League\HTMLToMarkdown\HtmlConverter;
use Symfony\Component\DomCrawler\Crawler;

class HtmlMarkdownConverter
{
    private readonly string $stripSelector;

    private readonly HtmlConverter $htmlConverter;

    /**
     * @param list<string> $stripSelectors
     */
    public function __construct(
        private readonly MarkdownCleaner $markdownCleaner,
        array                            $stripSelectors,
        private readonly ImageMode       $imageMode = ImageMode::Drop,
    ) {
        $isDroppingImages = $imageMode === ImageMode::Drop;
        $selectors = $isDroppingImages ? [...$stripSelectors, 'img'] : $stripSelectors;
        $this->stripSelector = implode(', ', $selectors);
        $this->htmlConverter = new HtmlConverter([
            'strip_tags' => true,
            'strip_placeholder_links' => true,
            'header_style' => 'atx',
        ]);
        $environment = $this->htmlConverter->getEnvironment();
        $environment->addConverter(new TextNodeConverter());
        $environment->addConverter(new TextLinkConverter());
        $environment->addConverter(new TableConverter());
    }

    public function convert(string $html): string
    {
        $stripped = $this->stripSelectors($html);
        $markdown = $this->htmlConverter->convert($stripped);

        return $this->markdownCleaner->clean($markdown);
    }

    public function convertRenderedMarkdown(string $html): string
    {
        return $this->htmlConverter->convert($html);
    }

    public function cleanText(string $markdown): string
    {
        return $this->markdownCleaner->clean($markdown);
    }

    private function stripSelectors(string $html): string
    {
        $crawler = new Crawler($html);

        foreach ($crawler->filter($this->stripSelector) as $node) {
            $node->parentNode?->removeChild($node);
        }

        if ($this->imageMode !== ImageMode::Alt) {
            return $crawler->outerHtml();
        }

        foreach ($crawler->filter('img') as $image) {
            $altText = $image instanceof \DOMElement ? $image->getAttribute('alt') : '';
            $image->parentNode?->replaceChild(new \DOMText($altText), $image);
        }

        return $crawler->outerHtml();
    }
}
