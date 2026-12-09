<?php

namespace FluffyDiscord\MarkdownProcessing\Tests\Bundle;

use FluffyDiscord\MarkdownProcessing\Converter\HtmlMarkdownConverter;
use FluffyDiscord\MarkdownProcessing\Xberg\XbergClient;
use FluffyDiscord\MarkdownProcessing\Xberg\XbergSheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpClient\Response\MockResponse;

class FluffyDiscordMarkdownProcessingBundleTest extends TestCase
{
    private const string PAGE = <<<'HTML'
        <html><head><title>Acme Café</title></head><body>
        <nav><a href="/">Home</a></nav>
        <h1>Delivery</h1>
        <p><img src="https://example.com/logo.png" alt="Logo"></p>
        <footer>Footer</footer>
        </body></html>
        HTML;

    private const string EMAIL = <<<'HTML'
        <html><head><title>Your order</title><style>p { color: red; }</style></head><body>
        <div style="display:none">Message preview</div>
        <h1>Order shipped – café</h1>
        <p><img src="https://example.com/logo.png" alt="Logo"></p>
        <img src="https://tracking.example.com/open.gif" width="1" height="1" alt="">
        </body></html>
        HTML;

    private ?TestKernel $kernel = null;

    #[\Override]
    protected function tearDown(): void
    {
        $this->kernel?->shutdown();
        new Filesystem()->remove(TestKernel::CACHE_DIRECTORY);
    }

    public function testTheWebPresetIsTheDefaultAndDropsImages(): void
    {
        $converter = $this->getConverter([]);

        self::assertSame("Acme Café\n\n# Delivery", $converter->convert(self::PAGE));
    }

    public function testTheEmailPresetStripsPreheadersAndTrackingPixelsAndKeepsOnlyAltText(): void
    {
        $converter = $this->getConverter(['html_converter' => ['strip_selectors' => 'email']]);

        self::assertSame("# Order shipped – café\n\nLogo", $converter->convert(self::EMAIL));
    }

    public function testACustomSelectorListStripsOnlyWhatItMatches(): void
    {
        $converter = $this->getConverter([
            'html_converter' => ['strip_selectors' => ['nav'], 'images' => 'keep'],
        ]);

        self::assertSame("Acme Café\n\n# Delivery\n\n![Logo](https://example.com/logo.png)\n\nFooter", $converter->convert(self::PAGE));
    }

    public function testWithoutAnXbergSectionThereIsNoXbergClient(): void
    {
        $this->bootKernel([]);

        self::assertFalse($this->kernel?->getContainer()->has(XbergClient::class));
    }

    public function testXbergSendsFilesToTheConfiguredBaseUrlThroughTheConfiguredClient(): void
    {
        $requestUrl = $this->extractThroughXberg(['base_url' => 'http://xberg.test', 'http_client' => 'test.xberg_http_client']);

        self::assertSame('http://xberg.test/extract', $requestUrl);
    }

    public function testXbergAsksTheConfiguredUrlResolverForTheServer(): void
    {
        $requestUrl = $this->extractThroughXberg(['url_resolver' => 'test.xberg_url_resolver', 'http_client' => 'test.xberg_http_client']);

        self::assertSame('http://resolved.test/extract', $requestUrl);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function provideInvalidXbergConfigs(): iterable
    {
        yield 'neither base_url nor url_resolver' => [['http_client' => 'test.xberg_http_client']];
        yield 'both base_url and url_resolver' => [['base_url' => 'http://xberg.test', 'url_resolver' => 'test.xberg_url_resolver']];
    }

    /**
     * @param array<string, mixed> $xbergConfig
     */
    #[DataProvider('provideInvalidXbergConfigs')]
    public function testXbergNeedsExactlyOneOfBaseUrlAndUrlResolver(array $xbergConfig): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->bootKernel(['xberg' => $xbergConfig]);
    }

    /**
     * @param array<string, mixed> $bundleConfig
     */
    private function getConverter(array $bundleConfig): HtmlMarkdownConverter
    {
        $this->bootKernel($bundleConfig);
        $converter = $this->kernel?->getContainer()->get(HtmlMarkdownConverter::class);
        self::assertInstanceOf(HtmlMarkdownConverter::class, $converter);

        return $converter;
    }

    /**
     * @param array<string, mixed> $xbergConfig
     */
    private function extractThroughXberg(array $xbergConfig): string
    {
        $this->bootKernel(['xberg' => $xbergConfig]);
        $container = $this->kernel?->getContainer();
        $client = $container?->get(XbergClient::class);
        self::assertInstanceOf(XbergClient::class, $client);

        $extraction = $client->extractFile($this->createFile(), 'prices.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response = $container?->get('test.xberg_response');

        self::assertSame('# Price list', $extraction->content);
        self::assertEquals([new XbergSheet('Prices', false, [[['Widget', '450']]]), new XbergSheet('Archive', true, [])], $extraction->sheets);
        self::assertInstanceOf(MockResponse::class, $response);

        return $response->getRequestUrl();
    }

    /**
     * @param array<string, mixed> $bundleConfig
     */
    private function bootKernel(array $bundleConfig): void
    {
        $this->kernel = new TestKernel($bundleConfig);
        $this->kernel->boot();
    }

    /**
     * @return resource
     */
    private function createFile()
    {
        $file = fopen('php://memory', 'r+b');
        self::assertIsResource($file);
        fwrite($file, '%PDF-1.4');
        rewind($file);

        return $file;
    }
}
