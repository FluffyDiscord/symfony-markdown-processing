<?php

namespace FluffyDiscord\MarkdownProcessing\Tests\Markdown;

use FluffyDiscord\MarkdownProcessing\Markdown\MarkdownCleaner;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MarkdownCleanerTest extends TestCase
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
    public static function provideMarkdownSyntax(): iterable
    {
        yield 'bold survives intact' => [
            'Brands **Acme, Globex and Initech** in stock.',
            'Brands **Acme, Globex and Initech** in stock.',
        ];
        yield 'strikethrough survives' => ['Price ~~500~~ 400 EUR.', 'Price ~~500~~ 400 EUR.'];
        yield 'blockquote survives' => ['> quoted text', '> quoted text'];
        yield 'blank quote lines keep quoted paragraphs apart' => [
            "> > Inner first.\n> > \n> > Inner second.\n> \n> Outer reply.",
            "> > Inner first.\n> >\n> > Inner second.\n>\n> Outer reply.",
        ];
        yield 'plus list marker survives' => ['+ list item', '+ list item'];
        yield 'setext underline survives under a heading' => ["Heading\n=== text", "Heading\n=== text"];
        yield 'links survive with their targets' => [
            'More in the [terms](https://example.com/terms).',
            'More in the [terms](https://example.com/terms).',
        ];
        yield 'bare urls survive' => [
            'Contact https://example.com/contact our email',
            'Contact https://example.com/contact our email',
        ];
    }

    #[DataProvider('provideMarkdownSyntax')]
    public function testMarkdownSyntaxIsNeverTreatedAsDecoration(string $input, string $expected): void
    {
        self::assertSame($expected, $this->cleaner->clean($input));
    }

    public function testDecorativeOnlyLinesAreDropped(): void
    {
        self::assertSame("Delivery\n5-year warranty", $this->cleaner->clean("Delivery\n◆ ◆ ◆\n5-year warranty"));
    }

    public function testThematicBreaksAreDropped(): void
    {
        self::assertSame("Delivery\nWarranty", $this->cleaner->clean("Delivery\n***\nWarranty"));
        self::assertSame("Delivery\nWarranty", $this->cleaner->clean("Delivery\n---\nWarranty"));
    }

    public function testWhitespaceCollapsesOutsideCodeAndKeepsIndentationAndHardBreaks(): void
    {
        $markdown = "Opening  hours: **9  to 5**   \nMonday\n \n\n\n\n- item\n    nested  text\n\n```\nkeep   this\n\n\n\nhere\n```";

        self::assertSame("Opening hours: **9 to 5**  \nMonday\n\n- item\n    nested text\n\n```\nkeep   this\n\n\n\nhere\n```", $this->cleaner->clean($markdown));
    }

    public function testHeadingsSurvive(): void
    {
        self::assertSame("# Delivery and payment\n\nFree over 50 EUR.", $this->cleaner->clean("# Delivery and payment\n\nFree over 50 EUR."));
    }
}
