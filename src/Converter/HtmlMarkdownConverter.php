<?php

namespace FluffyDiscord\MarkdownProcessing\Converter;

use FluffyDiscord\MarkdownProcessing\Markdown\MarkdownCleaner;
use League\HTMLToMarkdown\Converter\TableConverter;
use League\HTMLToMarkdown\HtmlConverter;
use Symfony\Component\DomCrawler\Crawler;

class HtmlMarkdownConverter
{
    private const array DATA_TABLE_PARTS = ['col', 'colgroup', 'tfoot', 'thead', 'th'];

    private const string OWN_CELLS_XPATH = './tr/*[self::td or self::th] | ./*/tr/*[self::td or self::th]';

    private const array BLOCK_TAGS = ['table', 'p', 'ul', 'ol', 'dl', 'pre', 'blockquote', 'hr', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'];

    private const string INLINE_AROUND_BLOCKS_XPATH = '//*[self::a or self::b or self::strong or self::i or self::em or self::u or self::s or self::strike or self::del or self::span or self::font]'
        . '[.//p or .//div or .//ul or .//ol or .//dl or .//pre or .//blockquote or .//table or .//hr or .//h1 or .//h2 or .//h3 or .//h4 or .//h5 or .//h6]';

    private readonly HtmlConverter $htmlConverter;

    /**
     * @param list<string> $stripSelectors
     * @param bool         $hardBreak      true: <br> is a plain "\n" instead of the two-space hard break
     */
    public function __construct(
        private readonly MarkdownCleaner $markdownCleaner,
        private readonly array           $stripSelectors,
        private readonly ImageMode       $imageMode = ImageMode::Drop,
        bool                             $hardBreak = false,
    ) {
        $this->htmlConverter = new HtmlConverter([
            'strip_tags' => true,
            'strip_placeholder_links' => true,
            'header_style' => 'atx',
            'hard_break' => $hardBreak,
        ]);
        $environment = $this->htmlConverter->getEnvironment();
        $environment->addConverter(new TextNodeConverter());
        $environment->addConverter(new TextLinkConverter());
        $environment->addConverter(new TableConverter());
        $environment->addConverter(new ListItemConverter());
    }

    /**
     * @param ImageMode|null $imageMode null: the configured mode
     */
    public function convert(string $html, ?ImageMode $imageMode = null): string
    {
        $stripped = $this->stripSelectors($html, $imageMode ?? $this->imageMode);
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

    private function stripSelectors(string $html, ImageMode $imageMode): string
    {
        $crawler = new Crawler($html);
        $isDroppingImages = $imageMode === ImageMode::Drop;
        $selectors = $isDroppingImages ? [...$this->stripSelectors, 'img'] : $this->stripSelectors;

        foreach ($crawler->filter(implode(', ', $selectors)) as $node) {
            $node->parentNode?->removeChild($node);
        }

        $inlinesAroundBlocks = iterator_to_array($crawler->filterXPath(self::INLINE_AROUND_BLOCKS_XPATH), false);

        foreach (array_reverse($inlinesAroundBlocks) as $inline) {
            $this->unwrapInline($inline);
        }

        $layoutTables = [];

        foreach ($crawler->filter('table') as $table) {
            $isLayoutTable = $table instanceof \DOMElement && $this->isLayoutTable($table);

            if ($isLayoutTable) {
                $layoutTables[] = $table;
            }
        }

        foreach (array_reverse($layoutTables) as $table) {
            $this->unwrapTable($table);
        }

        if ($imageMode !== ImageMode::Alt) {
            return $crawler->outerHtml();
        }

        foreach ($crawler->filter('img') as $image) {
            $altText = $image instanceof \DOMElement ? $image->getAttribute('alt') : '';
            $image->parentNode?->replaceChild(new \DOMText($altText), $image);
        }

        return $crawler->outerHtml();
    }

    /**
     * @invariant Readability's data table test, but a table holding a table or other blocks is always layout: a
     *            markdown table cell holds only inline text, so its cells become plain blocks.
     */
    private function isLayoutTable(\DOMElement $table): bool
    {
        $isPresentation = $table->getAttribute('role') === 'presentation';
        $isMarkedLayout = $table->getAttribute('datatable') === '0';
        $holdsBlocks = array_any(self::BLOCK_TAGS, static fn(string $tagName): bool => $table->getElementsByTagName($tagName)->length > 0);

        if ($isPresentation || $isMarkedLayout || $holdsBlocks) {
            return true;
        }

        $hasSummary = $table->getAttribute('summary') !== '';
        $hasCaption = $table->getElementsByTagName('caption')->length > 0;
        $dataParts = array_filter(self::DATA_TABLE_PARTS, static fn(string $tagName): bool => $table->getElementsByTagName($tagName)->length > 0);

        if ($hasSummary || $hasCaption || $dataParts !== []) {
            return false;
        }

        [$rowCount, $columnCount] = $this->countRowsAndColumns($table);
        $isSingleLine = $rowCount === 1 || $columnCount === 1;

        if ($isSingleLine) {
            return true;
        }

        $isLarge = $rowCount >= 10 || $columnCount > 4;

        if ($isLarge) {
            return false;
        }

        return $rowCount * $columnCount <= 10;
    }

    /**
     * @return array{int, int}
     */
    private function countRowsAndColumns(\DOMElement $table): array
    {
        $rowCount = 0;
        $columnCount = 0;

        foreach ($table->getElementsByTagName('tr') as $row) {
            $rowCount += max(1, (int) $row->getAttribute('rowspan'));
            $rowColumns = 0;

            foreach ($row->childNodes as $cell) {
                $isCell = $cell instanceof \DOMElement && in_array($cell->tagName, ['td', 'th'], true);
                $rowColumns += $isCell ? max(1, (int) $cell->getAttribute('colspan')) : 0;
            }

            $columnCount = max($columnCount, $rowColumns);
        }

        return [$rowCount, $columnCount];
    }

    private function unwrapTable(\DOMElement $table): void
    {
        $document = $table->ownerDocument;

        if ($document === null) {
            return;
        }

        $cells = new \DOMXPath($document)->query(self::OWN_CELLS_XPATH, $table);
        $blocks = $document->createElement('div');

        if ($cells === false || $blocks === false) {
            return;
        }

        foreach ($cells as $cell) {
            $block = $document->createElement('div');

            if (!$cell instanceof \DOMElement || $block === false) {
                continue;
            }

            while ($cell->firstChild instanceof \DOMNode) {
                $block->appendChild($cell->firstChild);
            }

            $blocks->appendChild($block);
        }

        $table->parentNode?->replaceChild($blocks, $table);
    }

    /**
     * @invariant Markdown can't put bold, italics or a link around a list or paragraph: such an element gives way to its content.
     */
    private function unwrapInline(\DOMNode $inline): void
    {
        $parent = $inline->parentNode;

        if ($parent === null) {
            return;
        }

        while ($inline->firstChild instanceof \DOMNode) {
            $parent->insertBefore($inline->firstChild, $inline);
        }

        $parent->removeChild($inline);
    }
}
