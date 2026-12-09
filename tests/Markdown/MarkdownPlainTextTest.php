<?php

namespace FluffyDiscord\MarkdownProcessing\Tests\Markdown;

use FluffyDiscord\MarkdownProcessing\Markdown\MarkdownEnvironment;
use FluffyDiscord\MarkdownProcessing\Markdown\MarkdownPlainText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MarkdownPlainTextTest extends TestCase
{
    private MarkdownPlainText $plainText;

    #[\Override]
    protected function setUp(): void
    {
        $this->plainText = new MarkdownPlainText(new MarkdownEnvironment());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideMarkdown(): iterable
    {
        yield 'heading, emphasis and link target all leave' => [
            "## Service\n\nFast **repairs** and [express pickup](https://example.com/pickup-form) of your parcel.",
            "Service\nFast repairs and express pickup of your parcel.",
        ];

        yield 'diacritics and case survive verbatim' => [
            'Příliš žluťoučký KŮŇ úpěl ďábelské ódy.',
            'Příliš žluťoučký KŮŇ úpěl ďábelské ódy.',
        ];

        yield 'list markers leave, item text stays' => [
            "- first item\n- second [link](/x) item",
            "first item\nsecond link item",
        ];

        yield 'fenced code content is excluded, not rewritten' => [
            "> quote\n\n***\n\n```\n[code](/x)\n```",
            'quote',
        ];

        yield 'reference links collapse to their label' => [
            "[ref link][r] text\n\n[r]: https://example.com/r",
            'ref link text',
        ];

        yield 'images drop entirely, inline code keeps its literal' => [
            '[a [b] c](/nested) and `café` and ![picture](/img.png)',
            'a [b] c and café and',
        ];

        yield 'soft and hard line breaks keep words apart' => [
            "Thanks\nJane  \nDoe",
            "Thanks\nJane\nDoe",
        ];

        yield 'strikethrough markers leave' => [
            'Text with ~~strikethrough~~ inside.',
            'Text with strikethrough inside.',
        ];
    }

    #[DataProvider('provideMarkdown')]
    public function testMarkdownBecomesPlainProse(string $markdown, string $expected): void
    {
        self::assertSame($expected, $this->plainText->toPlainText($markdown));
    }

    public function testPlainProseIsUnchanged(): void
    {
        $prose = 'ACME travel case for the trimmer';

        self::assertSame($prose, $this->plainText->toPlainText($prose));
    }
}
