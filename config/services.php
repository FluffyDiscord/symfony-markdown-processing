<?php

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use FluffyDiscord\MarkdownProcessing\Converter\HtmlMarkdownConverter;
use FluffyDiscord\MarkdownProcessing\Markdown\MarkdownCleaner;
use FluffyDiscord\MarkdownProcessing\Markdown\MarkdownEnvironment;
use FluffyDiscord\MarkdownProcessing\Markdown\MarkdownPlainText;
use FluffyDiscord\MarkdownProcessing\Markdown\MarkdownSanitizer;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()->defaults()->autowire()->private();

    $services->set(MarkdownCleaner::class);
    $services->set(MarkdownEnvironment::class);
    $services->set(MarkdownSanitizer::class);
    $services->set(MarkdownPlainText::class);
    $services->set(HtmlMarkdownConverter::class);
};
