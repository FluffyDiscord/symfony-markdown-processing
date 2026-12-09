<?php

namespace FluffyDiscord\MarkdownProcessing\Tests\Bundle;

use FluffyDiscord\MarkdownProcessing\Converter\HtmlMarkdownConverter;
use FluffyDiscord\MarkdownProcessing\FluffyDiscordMarkdownProcessingBundle;
use FluffyDiscord\MarkdownProcessing\Xberg\StaticXbergUrlResolver;
use FluffyDiscord\MarkdownProcessing\Xberg\XbergClient;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpKernel\Kernel;

class TestKernel extends Kernel implements CompilerPassInterface
{
    public const string CACHE_DIRECTORY = __DIR__ . '/../../.phpunit.cache/kernel';

    public const string XBERG_BODY = '{"results":[{"content":"# Price list","metadata":{"format":{"format_type":"excel"},"additional":{"hidden_sheets":"Archive"}},"pages":[{"sheet_name":"Prices","tables":[{"cells":[["Widget",450]]}]},{"sheet_name":"Archive","tables":[]}]}]}';

    /**
     * @param array<string, mixed> $bundleConfig
     */
    public function __construct(
        private readonly array $bundleConfig,
    ) {
        parent::__construct('test' . hash('xxh128', serialize($bundleConfig)), false);
    }

    #[\Override]
    public function registerBundles(): iterable
    {
        return [new FrameworkBundle(), new FluffyDiscordMarkdownProcessingBundle()];
    }

    #[\Override]
    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load($this->configureContainer(...));
    }

    #[\Override]
    public function getCacheDir(): string
    {
        return self::CACHE_DIRECTORY . '/' . $this->environment;
    }

    #[\Override]
    public function getLogDir(): string
    {
        return $this->getCacheDir();
    }

    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        foreach ([HtmlMarkdownConverter::class, XbergClient::class] as $id) {
            if ($container->hasDefinition($id)) {
                $container->getDefinition($id)->setPublic(true);
            }
        }
    }

    private function configureContainer(ContainerBuilder $container): void
    {
        $container->loadFromExtension('framework', [
            'secret' => 'test',
            'serializer' => ['enabled' => true],
            'property_info' => ['enabled' => true],
        ]);
        $container->loadFromExtension('fluffy_discord_markdown_processing', $this->bundleConfig);

        $container->register('test.xberg_response', MockResponse::class)->setArguments([self::XBERG_BODY])->setPublic(true);
        $container->register('test.xberg_http_client', MockHttpClient::class)->setArguments([new Reference('test.xberg_response')]);
        $container->register('test.xberg_url_resolver', StaticXbergUrlResolver::class)->setArguments(['http://resolved.test']);
    }
}
