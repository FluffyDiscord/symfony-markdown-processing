# Markdown processing for Symfony

Symfony bundle that turns web pages, emails and office documents into clean markdown and plain text.

## Features

- [HTML to markdown](#html-to-markdown) — only the page's main content; no leftover tags, entities or stray whitespace
- [Presets](#configuration) — `web` and `email` work without configuration; your own CSS selectors otherwise
- [Markdown sanitizer](#markdown-sanitizer) — strips scripts, event handlers and `javascript:` links; code stays untouched
- [Plain text](#plain-text) — markdown to plain prose for search indexes and embeddings
- [Document extraction](#document-extraction) — PDF and Office files to markdown through an Xberg server
- [Several Xberg servers](#several-xberg-servers) — your own URL resolver spreads files across servers
- [Spreadsheets](#spreadsheets) — cell values per sheet, hidden sheets marked

## Install

```bash
composer require fluffydiscord/markdown-processing
```

Requires PHP 8.5 and Symfony 8.1 or later.

> Flex registers the bundle. Without Flex, add `FluffyDiscord\MarkdownProcessing\FluffyDiscordMarkdownProcessingBundle::class => ['all' => true]` to `config/bundles.php`.

## Usage

1. Converting emails? Switch the preset in `config/packages/fluffy_discord_markdown_processing.yaml`. Web pages need no config.

```yaml
fluffy_discord_markdown_processing:
    html_converter:
        strip_selectors: email
```

2. Inject the services and call them:

```php
use FluffyDiscord\MarkdownProcessing\Converter\HtmlMarkdownConverter;
use FluffyDiscord\MarkdownProcessing\Markdown\MarkdownPlainText;
use FluffyDiscord\MarkdownProcessing\Markdown\MarkdownSanitizer;

class PageIndexer
{
    public function __construct(
        private readonly HtmlMarkdownConverter $converter,
        private readonly MarkdownSanitizer     $sanitizer,
        private readonly MarkdownPlainText     $plainText,
    ) {}

    public function index(string $html): void
    {
        $markdown = $this->sanitizer->sanitize($this->converter->convert($html));
        $searchText = $this->plainText->toPlainText($markdown);
        // store $markdown, index $searchText
    }
}
```

## HTML to markdown

`HtmlMarkdownConverter::convert()` returns the page's main content as markdown:

- Everything `strip_selectors` matches is removed first: navigation, header, footer, forms, cookie bars and the like.
- No HTML tags are left over. Tags without a markdown equivalent are dropped and their text stays.
- `&`, `<` and `>` are written plainly. Text that would read as an entity, tag or quote stays escaped (`&amp;copy;`, `&lt;b>`, a line starting `&gt;`).
- `&nbsp;` is a plain space.
- Links without `href` become plain text. Links without text, such as image-only links once images are dropped, disappear.
- Spaces collapse outside code and blank lines collapse to one. Indentation and hard line breaks inside a paragraph stay.
- Dot leaders shrink to one character (`Contents ........ 2` → `Contents . 2`). Lines of pure decoration (`◆ ◆ ◆`, `***`, `---`) are dropped.
- Headings come out as `#`, data tables as markdown tables. Layout tables (`role="presentation"`, nested tables, one row or column, small grids without headers) become their cells' text, one block per cell, the way Readability tells them apart.

```html
<nav><a href="/">Home</a></nav>
<h2> Opening hours</h2>
<p>Salt &amp; pepper,  <strong>Mon–Fri</strong>  9–17,  <a href="/contact"> contact us </a></p>
<p>Contents ........ 2</p>
<p><a href="/gallery"><img src="/photo.jpg" alt=""></a></p>
<p><a role="tab">Reviews</a></p>
<div class="cookie-bar">We use cookies</div>
```

becomes

```markdown
## Opening hours

Salt & pepper, **Mon–Fri** 9–17, [contact us](/contact)

Contents . 2

Reviews
```

Already have markdown? `cleanText()` runs only the cleanup: whitespace, leaders and decoration.

Need another image mode for one call? Pass it as the second argument: `convert($html, ImageMode::Drop)`.

## Markdown sanitizer

`MarkdownSanitizer::sanitize()` removes active HTML from markdown:

- `<script>` and `<style>` blocks
- `<iframe>`, `<object>`, `<embed>`, `<base>`, `<meta>`, `<link>`, `<form>`, `<svg>` and `<math>` tags
- `on…` event handler attributes
- `javascript:` in `href` and `src`, replaced by `#`

Inline code and fenced code keep their content. Markdown and `<`/`>` in prose stay as written.

> Other inline HTML stays too. Render the result with a markdown renderer that escapes HTML.

## Plain text

`MarkdownPlainText::toPlainText()` drops markup, link targets, images and fenced code. Inline code keeps its text. Each block and line break starts a new line; spaces and blank lines collapse.

```php
$plainText->toPlainText("## Service\n\nFast **repairs** and [pickup](https://example.com/pickup).");
// "Service\nFast repairs and pickup."
```

Need the same parser elsewhere? `MarkdownEnvironment::createParser()` and `createHtmlRenderer()` give CommonMark with strikethrough and tables.

Rewriting links or other nodes in stored markdown? Parse it, change the nodes, render it, and turn the HTML back with `HtmlMarkdownConverter::convertRenderedMarkdown()`. It writes text, links and tables the same way `convert()` does, without stripping selectors or cleaning.

## Configuration

```yaml
fluffy_discord_markdown_processing:
    html_converter:
        strip_selectors: web
        images: ~
        hard_break: false
    xberg:
        base_url: '%env(XBERG_URL)%'
        url_resolver: ~
        http_client: http_client
```

| Option | Default | Meaning |
|---|---|---|
| `html_converter.strip_selectors` | `web` | `web` = page chrome: nav, header, footer, aside, forms, buttons, scripts, hidden elements, cookie bars, breadcrumbs; `email` = head, scripts, styles, hidden preheaders, 1×1 tracking pixels; or a list of CSS selectors |
| `html_converter.images` | `~` | `drop` = removed; `alt` = alt text only, no URL; `keep` = `![alt](src)`; `~` = `alt` for `email`, `drop` otherwise |
| `html_converter.hard_break` | `false` | `true` = `<br>` is a newline alone; `false` = two spaces and a newline |
| `xberg` | off | Section left out → no `XbergClient` service |
| `xberg.base_url` | `~` | Xberg server URL; set this or `url_resolver`, never both |
| `xberg.url_resolver` | `~` | Service id of your `XbergUrlResolverInterface`, see [Several Xberg servers](#several-xberg-servers) |
| `xberg.http_client` | `http_client` | HTTP client service id, e.g. a scoped client; requests time out after 30 s idle, 600 s total |

The preset selectors live in the `ChromeSelectors` and `EmailSelectors` enums, one case per group. Use them in your own `DomCrawler` code:

```php
use FluffyDiscord\MarkdownProcessing\Selector\ChromeSelectors;

$selectors = ChromeSelectors::combine(ChromeSelectors::Tags, ChromeSelectors::Attributes, ChromeSelectors::Layout);
$crawler->filter(implode(', ', $selectors));
```

> `ChromeSelectors::Layout` (classes and ids containing `header`, `footer`, `menu`, `sidebar` and the like) and `ChromeSelectors::Navigation` aren't part of the `web` preset.

## Document extraction

Skip this section unless you convert files.

1. Install the packages the Xberg client needs:

```bash
composer require symfony/http-client symfony/mime symfony/serializer symfony/property-access symfony/property-info phpdocumentor/reflection-docblock
```

2. Run an Xberg server, `compose.yaml`:

```yaml
services:
    xberg:
        image: ghcr.io/xberg-io/xberg:1.2.6-core
        expose:
            - "8000"
```

3. `.env`

```dotenv
XBERG_URL=http://xberg:8000
```

4. `config/packages/fluffy_discord_markdown_processing.yaml`

```yaml
fluffy_discord_markdown_processing:
    xberg:
        base_url: '%env(XBERG_URL)%'
```

5. Inject `XbergClient` and send the file:

```php
$extraction = $xberg->extractFile(fopen($path, 'rb'), 'terms.pdf', 'application/pdf');
$markdown = $sanitizer->sanitize($extraction->content);
```

Each file may take up to 10 minutes.

`XbergClient` reads Xberg's answers with its own named serializer, `serializer.fluffy_discord_xberg` (snake_case keys). When the Serializer component is installed, the bundle adds it to your `framework.serializer` config. Enabling `xberg` without the packages from step 1 fails while the container builds and names the missing ones.

| Exception | When |
|---|---|
| `XbergUnavailableException` | 5xx, 408, 429 or connection failure → retry later |
| `XbergExtractionException` | Other 4xx, unreadable answer or no text found → don't retry |

## Several Xberg servers

`XbergClient` asks `XbergUrlResolverInterface` for the server URL on every file. Spread files over several servers with your own resolver:

```php
namespace App\Xberg;

use FluffyDiscord\MarkdownProcessing\Xberg\XbergUrlResolverInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class RoundRobinXbergUrlResolver implements XbergUrlResolverInterface
{
    private int $requestCount = 0;

    /**
     * @param list<string> $urls
     */
    public function __construct(
        #[Autowire(env: 'csv:XBERG_URLS')]
        private readonly array $urls,
    ) {}

    public function resolve(): string
    {
        $url = $this->urls[$this->requestCount % count($this->urls)];
        $this->requestCount++;

        return $url;
    }
}
```

```yaml
fluffy_discord_markdown_processing:
    xberg:
        url_resolver: App\Xberg\RoundRobinXbergUrlResolver
```

```dotenv
XBERG_URLS=http://xberg-1:8000,http://xberg-2:8000
```

## Spreadsheets

xlsx, xls, ods and csv files also fill `$extraction->sheets`, one `XbergSheet` per sheet. Other formats leave it empty.

```php
foreach ($extraction->sheets as $sheet) {
    if ($sheet->hidden) {
        continue;
    }

    foreach ($sheet->tables as $rows) {
        // $rows: list<list<string>>, empty cells are ''
    }
}
```

- CSV files give one sheet with `name` `null`.
- Merged cells keep their value in the first cell only; the rest are `''`.

## License

AGPL-3.0-or-later, see [LICENSE](LICENSE).
