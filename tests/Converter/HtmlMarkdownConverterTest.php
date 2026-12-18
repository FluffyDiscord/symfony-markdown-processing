<?php

namespace FluffyDiscord\MarkdownProcessing\Tests\Converter;

use FluffyDiscord\MarkdownProcessing\Converter\HtmlMarkdownConverter;
use FluffyDiscord\MarkdownProcessing\Converter\ImageMode;
use FluffyDiscord\MarkdownProcessing\Markdown\MarkdownCleaner;
use FluffyDiscord\MarkdownProcessing\Markdown\MarkdownEnvironment;
use FluffyDiscord\MarkdownProcessing\Selector\StripSelectorPreset;
use PHPUnit\Framework\TestCase;

class HtmlMarkdownConverterTest extends TestCase
{
    private const string PAGE = <<<'HTML'
        <html><head><style>p { color: red; }</style></head><body>
        <nav><a href="/">Home</a></nav>
        <div class="preheader">Message preview</div>
        <h1>Delivery</h1>
        <p>Free over <strong>50 €</strong>.</p>
        <p><img src="https://example.com/logo.png" alt="Acme Café logo"></p>
        <script>alert(1)</script>
        <footer>Footer</footer>
        </body></html>
        HTML;

    public function testTheWebPresetStripsPageChromeAndImages(): void
    {
        $converter = new HtmlMarkdownConverter(new MarkdownCleaner(), StripSelectorPreset::Web->getSelectors());

        self::assertSame("Message preview\n\n# Delivery\n\nFree over **50 €**.", $converter->convert(self::PAGE));
    }

    public function testCustomSelectorsStripOnlyWhatTheyMatchAndCanKeepImages(): void
    {
        $converter = new HtmlMarkdownConverter(new MarkdownCleaner(), ['script', 'style', '[class*="preheader"]'], ImageMode::Keep);

        self::assertSame("[Home](/)\n\n# Delivery\n\nFree over **50 €**.\n\n![Acme Café logo](https://example.com/logo.png)\n\nFooter", $converter->convert(self::PAGE));
    }

    public function testTextComesOutAsReadersSeeIt(): void
    {
        $converter = new HtmlMarkdownConverter(new MarkdownCleaner(), ['script']);

        $markdown = $converter->convert('<h2> Opening hours</h2>' . '<p>Main hall<br> 1 Example Street </p>' . '<p>&nbsp;&nbsp;&nbsp;&nbsp;Open&nbsp; daily</p>' . '<p>&gt; 18 only, 3 &lt; 5</p>' . '<p>Salt &amp; pepper, R&amp;D, <strong>Full</strong>  price,  <a href="/terms"> terms </a></p>' . "<div> \n </div><p>Literally &amp;amp; and &amp;copy; and &lt;b&gt;</p>" . '<ul><li><a role="tab" data-bs-toggle="tab">First tab</a></li></ul>' . '<p><a href="/gallery/1"><img src="/photo.jpg" alt=""></a></p>' . "<table>\n  <tr>\n    <th>\n      Level\n    </th>\n    <td>\n      Beginner,\n      Advanced\n    </td>\n  </tr>\n</table>");

        self::assertSame("## Opening hours\n\nMain hall  \n1 Example Street\n\nOpen daily\n\n&gt; 18 only, 3 < 5\n\nSalt & pepper, R&D, **Full** price, [terms](/terms)\n\nLiterally &amp;amp; and &amp;copy; and &lt;b>\n\n- First tab\n\n| Level | Beginner, Advanced |\n|---|---|", $markdown);
    }

    public function testRenderedMarkdownComesBackUnchanged(): void
    {
        $converter = new HtmlMarkdownConverter(new MarkdownCleaner(), ['script', 'img']);
        $environment = new MarkdownEnvironment();
        $markdown = "## Prices\n\n| Size | Price |\n|---|---|\n| S & M | 3 < 5 € |\n\nAges 3 > 2, see [terms](https://example.com/terms) and ![Logo](https://example.com/logo.png).";
        $html = $environment->createHtmlRenderer()->renderDocument($environment->createParser()->parse($markdown))->getContent();

        self::assertSame($markdown, $converter->convertRenderedMarkdown($html));
    }

    public function testAltModeReplacesImagesWithTheirAltTextAndNoUrl(): void
    {
        $converter = new HtmlMarkdownConverter(new MarkdownCleaner(), ['script'], ImageMode::Alt);

        $markdown = $converter->convert('<p><img alt="Logo" src="https://example.com/logo.png"></p><p><img alt="" src="cid:pixel@example.com"></p>');

        self::assertSame('Logo', $markdown);
        self::assertStringNotContainsString('](', $markdown);
    }

    public function testLayoutTablesBecomeBlocksAndDataTablesStayTables(): void
    {
        $converter = new HtmlMarkdownConverter(new MarkdownCleaner(), ['script']);
        $data = '<table><tr><th>Item</th><th>Price</th></tr><tr><td>Chair</td><td>79 EUR</td></tr></table>';
        $layout = '<table><tr><td><table role="presentation"><tr><td><h2>Order shipped</h2></td></tr>'
            . '<tr><td><p>Your parcel is on its way.</p><pre>Tracking: 123</pre></td></tr></table></td></tr>'
            . '<tr><td>' . $data . '</td></tr></table>';

        $wideLayout = '<table><tr><td>Mon</td><td>Tue</td><td>Wed</td><td>Thu</td><td>Fri</td></tr>'
            . '<tr><td><p>Open</p></td><td>Open</td><td>Open</td><td>Open</td><td>Closed</td></tr></table>';

        $markdown = $converter->convert($layout . $wideLayout);

        self::assertSame("## Order shipped\n\nYour parcel is on its way.\n\n```\nTracking: 123\n```\n\n| Item | Price |\n|---|---|\n| Chair | 79 EUR |\n\nMon\n\nTue\n\nWed\n\nThu\n\nFri\n\nOpen\n\nOpen\n\nOpen\n\nOpen\n\nClosed", $markdown);
    }

    public function testListItemLinesStartAtTheMarkersEnd(): void
    {
        $converter = new HtmlMarkdownConverter(new MarkdownCleaner(), ['script']);

        $markdown = $converter->convert('<ul><li><ul><li>alpha</li><li>beta</li></ul></li><li><pre>make build</pre></li></ul>');

        self::assertSame("- - alpha\n  - beta\n- ```\n  make build\n  ```", $markdown);
    }

    public function testHardBreakWritesLineBreaksWithoutTrailingSpaces(): void
    {
        $twoSpaceConverter = new HtmlMarkdownConverter(new MarkdownCleaner(), ['script']);
        $newlineConverter = new HtmlMarkdownConverter(new MarkdownCleaner(), ['script'], hardBreak: true);
        $html = '<div>Jane Doe<br>Sales, <b>Acme</b><br></div><div><a href="https://example.com">example.com</a></div>';

        self::assertSame("Jane Doe  \nSales, **Acme**\n\n[example.com](https://example.com)", $twoSpaceConverter->convert($html));
        self::assertSame("Jane Doe\nSales, **Acme**\n\n[example.com](https://example.com)", $newlineConverter->convert($html));
    }

    public function testACallCanDropImagesTheConverterKeeps(): void
    {
        $converter = new HtmlMarkdownConverter(new MarkdownCleaner(), ['script'], ImageMode::Keep);
        $html = '<p>Logo <img src="https://example.com/logo.png" alt="Acme"></p>';

        self::assertSame('Logo', $converter->convert($html, ImageMode::Drop));
        self::assertSame('Logo ![Acme](https://example.com/logo.png)', $converter->convert($html));
    }

    public function testInlineFormattingAroundBlocksGivesWayToTheBlocks(): void
    {
        $converter = new HtmlMarkdownConverter(new MarkdownCleaner(), ['script']);

        $markdown = $converter->convert('<p>Your pack:</p><strong><ul><li>VIP bonus</li><li>Gun oil</li></ul></strong><a href="https://example.com"><div>Shop</div></a>');

        self::assertSame("Your pack:\n\n- VIP bonus\n- Gun oil\n\nShop", $markdown);
    }
}
