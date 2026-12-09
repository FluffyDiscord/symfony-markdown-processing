<?php

namespace FluffyDiscord\MarkdownProcessing\Tests\Markdown;

use FluffyDiscord\MarkdownProcessing\Markdown\MarkdownCleaner;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MarkdownCleanerFillerRunTest extends TestCase
{
    private MarkdownCleaner $cleaner;

    #[\Override]
    protected function setUp(): void
    {
        $this->cleaner = new MarkdownCleaner();
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideCollapsedRuns(): iterable
    {
        yield 'table of contents dot leader' => [
            'Contents ' . str_repeat('.', 170) . ' 1',
            'Contents . 1',
        ];
        yield 'dot leader in a list item' => [
            '- 2\. Embedding with your own iframe' . str_repeat('.', 90) . ' 6',
            '- 2\. Embedding with your own iframe. 6',
        ];
        yield 'dash and underscore fillers inside prose' => ['Signature ________ date ---------- end', 'Signature _ date - end'];
        yield 'dot leader inside a heading keeps the heading level' => [
            '### Chapter ' . str_repeat('.', 20) . ' 3',
            '### Chapter . 3',
        ];
        yield 'filler inside a table cell' => ['| Contents ........ | 1 |', '| Contents . | 1 |'];
        yield 'ellipsis and equals fillers' => ['See ………… and ======== end', 'See … and = end'];
        yield 'inline triple backticks open no fence' => ["```x``` text\nContents ........ 1", "```x``` text\nContents . 1"];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideMarkdownSyntax(): iterable
    {
        yield 'heading behind a list marker' => ['1. #### 1\. XML FILE'];
        yield 'dash thematic break' => ['----------'];
        yield 'underscore thematic break' => ['__________'];
        yield 'setext underline' => ["Heading\n=========="];
        yield 'table separator row' => ["| Code | Description |\n|:--------|---------:|"];
        yield 'table separator row inside a blockquote' => ['> |---------|:---------:|'];
        yield 'ellipsis' => ['And so on...'];
        yield 'backtick fence and its content' => ["```\nx = '....';\n```"];
        yield 'tilde fence keeps an inner backtick fence line and content' => ["~~~~\n```\nx = '========';\n~~~~"];
        yield 'fence inside a list item' => ["- ```\n  x = '....';\n  ```"];
        yield 'fence inside a blockquote' => ["> ```\n> x = '____';\n> ```"];
        yield 'rating stars' => ['Rating ★★★★★'];
        yield 'empty table cells' => ['| a |||| b |'];
        yield 'escaped backslashes' => ['C:\\\\\\\\server'];
    }

    #[DataProvider('provideCollapsedRuns')]
    public function testCollapsesARunOfOneFillerCharacter(string $text, string $expected): void
    {
        self::assertSame($expected, $this->cleaner->collapseFillerRuns($text));
    }

    #[DataProvider('provideMarkdownSyntax')]
    public function testLeavesMarkdownSyntaxUntouched(string $markdown): void
    {
        self::assertSame($markdown, $this->cleaner->collapseFillerRuns($markdown));
    }

    public function testCollapsesAgainAfterAFenceCloses(): void
    {
        $markdown = "```\n.......\n```\nContents ........ 1";

        self::assertSame("```\n.......\n```\nContents . 1", $this->cleaner->collapseFillerRuns($markdown));
    }

    public function testCleaningAnExtractedPageCollapsesItsLeaders(): void
    {
        self::assertSame("# Contents\n\nDelivery . 2", $this->cleaner->clean("# Contents\n\nDelivery .......... 2"));
    }

    public function testCleaningDropsALineOfOnlyFiller(): void
    {
        self::assertSame("Introduction\n\nNext", $this->cleaner->clean("Introduction\n\n..........\n\n…………\n\nNext"));
    }
}
