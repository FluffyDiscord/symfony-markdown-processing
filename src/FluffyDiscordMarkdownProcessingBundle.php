<?php

namespace FluffyDiscord\MarkdownProcessing;

use FluffyDiscord\MarkdownProcessing\Converter\HtmlMarkdownConverter;
use FluffyDiscord\MarkdownProcessing\Converter\ImageMode;
use FluffyDiscord\MarkdownProcessing\Selector\StripSelectorPreset;
use FluffyDiscord\MarkdownProcessing\Xberg\StaticXbergUrlResolver;
use FluffyDiscord\MarkdownProcessing\Xberg\XbergClient;
use FluffyDiscord\MarkdownProcessing\Xberg\XbergUrlResolverInterface;
use phpDocumentor\Reflection\DocBlockFactory;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Symfony\Component\Mime\Part\Multipart\FormDataPart;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use Symfony\Component\PropertyInfo\PropertyInfoExtractor;
use Symfony\Component\Serializer\Serializer;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

class FluffyDiscordMarkdownProcessingBundle extends AbstractBundle
{
    private const string XBERG_SERIALIZER_NAME = 'fluffy_discord_xberg';

    private const array XBERG_PACKAGE_CLASSES = [
        'symfony/http-client' => HttpClient::class,
        'symfony/mime' => FormDataPart::class,
        'symfony/serializer' => Serializer::class,
        'symfony/property-access' => PropertyAccessor::class,
        'symfony/property-info' => PropertyInfoExtractor::class,
        'phpdocumentor/reflection-docblock' => DocBlockFactory::class,
    ];

    #[\Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->import('../config/definition.php');
    }

    #[\Override]
    public function prependExtension(ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $hasSerializer = class_exists(Serializer::class);

        if (!$hasSerializer) {
            return;
        }

        $container->prependExtensionConfig('framework', [
            'serializer' => [
                'named_serializers' => [
                    self::XBERG_SERIALIZER_NAME => ['name_converter' => 'serializer.name_converter.camel_case_to_snake_case'],
                ],
            ],
        ]);
    }

    /**
     * @param array<array-key, mixed> $config
     */
    #[\Override]
    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $configurator->import('../config/services.php');
        $services = $configurator->services();

        /** @var array{strip_selectors: string|list<string>, images: ImageMode|null, hard_break: bool} $converterConfig */
        $converterConfig = $config['html_converter'];
        $stripSelectors = $converterConfig['strip_selectors'];
        $preset = is_string($stripSelectors) ? StripSelectorPreset::from($stripSelectors) : null;
        $presetImageMode = $preset?->getImageMode() ?? ImageMode::Drop;

        $converter = $services->get(HtmlMarkdownConverter::class);
        $converter->arg('$stripSelectors', $preset?->getSelectors() ?? $stripSelectors);
        $converter->arg('$imageMode', $converterConfig['images'] ?? $presetImageMode);
        $converter->arg('$hardBreak', $converterConfig['hard_break']);

        /** @var array{enabled: bool, base_url: string|null, url_resolver: string|null, http_client: string} $xbergConfig */
        $xbergConfig = $config['xberg'];

        if (!$xbergConfig['enabled']) {
            return;
        }

        $this->checkXbergPackages();
        $urlResolverId = $xbergConfig['url_resolver'];

        if ($urlResolverId === null) {
            $urlResolverId = StaticXbergUrlResolver::class;
            $services->set($urlResolverId)->args([$xbergConfig['base_url']]);
        }

        $services->alias(XbergUrlResolverInterface::class, $urlResolverId);
        $services->set(XbergClient::class)->args([
            service($xbergConfig['http_client']),
            service(XbergUrlResolverInterface::class),
            service('serializer.' . self::XBERG_SERIALIZER_NAME),
        ]);
    }

    private function checkXbergPackages(): void
    {
        $missingPackages = array_keys(array_filter(self::XBERG_PACKAGE_CLASSES, static fn(string $class): bool => !class_exists($class)));

        if ($missingPackages === []) {
            return;
        }

        $packageList = implode(' ', $missingPackages);

        throw new \LogicException(sprintf('Xberg document extraction needs "%s". Run "composer require %s".', implode('", "', $missingPackages), $packageList));
    }
}
