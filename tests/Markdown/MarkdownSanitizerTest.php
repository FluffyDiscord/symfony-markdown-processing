<?php

namespace FluffyDiscord\MarkdownProcessing\Tests\Markdown;

use FluffyDiscord\MarkdownProcessing\Markdown\MarkdownSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MarkdownSanitizerTest extends TestCase
{
    private MarkdownSanitizer $sanitizer;

    #[\Override]
    protected function setUp(): void
    {
        $this->sanitizer = new MarkdownSanitizer();
    }

    public function testItStripsAScriptBlockFromProse(): void
    {
        $sanitized = $this->sanitizer->sanitize('Hello <script>alert(1)</script> world');

        self::assertSame('Hello  world', $sanitized);
    }

    public function testItStripsInlineEventHandlers(): void
    {
        $sanitized = $this->sanitizer->sanitize('text <img src=x onerror=alert(1)> more');

        self::assertSame('text <img src=x> more', $sanitized);
    }

    public function testItStripsSlashSeparatedEventHandlers(): void
    {
        $sanitized = $this->sanitizer->sanitize('text <img src=x/onerror=alert(1)> more');

        self::assertSame('text <img src=x> more', $sanitized);
    }

    public function testItNeutralisesJavascriptUris(): void
    {
        $sanitized = $this->sanitizer->sanitize('<a href="javascript:alert(1)">x</a>');

        self::assertStringNotContainsString('javascript:', $sanitized);
    }

    public function testItRemovesDangerousTags(): void
    {
        $sanitized = $this->sanitizer->sanitize('before <iframe src=//evil></iframe> after');

        self::assertSame('before  after', $sanitized);
    }

    /**
     * A markdown sanitizer must not mangle legitimate content the way an HTML sanitizer does.
     */
    #[DataProvider('preservedContent')]
    public function testItPreservesLegitimateMarkdown(string $markdown): void
    {
        self::assertSame($markdown, $this->sanitizer->sanitize($markdown));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function preservedContent(): iterable
    {
        yield 'comparison operators in prose' => ['if a < b and c > d then stop'];
        yield 'fenced code with html and script' => ["```html\n<div class=\"x\">hi</div>\n<script>alert(1)</script>\n```"];
        yield 'inline code with a tag name' => ['Use the `<script>` tag carefully.'];
        yield 'double backtick inline code with a tag' => ['Use ``<script>`` inline safely.'];
        yield 'markdown links and images' => ['See [site](https://example.com) and ![img](https://example.com/logo.png)'];
    }
}
