<?php

namespace Symfony\Component\Config\Definition\Configurator;

use FluffyDiscord\MarkdownProcessing\Converter\ImageMode;
use FluffyDiscord\MarkdownProcessing\Selector\StripSelectorPreset;

return static function (DefinitionConfigurator $definition): void {
    $isInvalidStripSelectors = static function (mixed $value): bool {
        $isPreset = is_string($value) && StripSelectorPreset::tryFrom($value) !== null;
        $isList = is_array($value) && array_is_list($value);
        $strings = is_array($value) ? array_filter($value, is_string(...)) : [];
        $isSelectorList = $isList && $strings === $value;

        return !$isPreset && !$isSelectorList;
    };

    $isInvalidXberg = static function (mixed $xberg): bool {
        if (!is_array($xberg)) {
            return false;
        }

        $isEnabled = $xberg['enabled'] === true;
        $hasBaseUrl = $xberg['base_url'] !== null;
        $hasUrlResolver = $xberg['url_resolver'] !== null;
        $hasOneSource = $hasBaseUrl !== $hasUrlResolver;

        return $isEnabled && !$hasOneSource;
    };

    $definition
        ->rootNode()
        ->children()
        ->arrayNode('html_converter')
        ->addDefaultsIfNotSet()
        ->children()
        ->variableNode('strip_selectors')
        ->defaultValue(StripSelectorPreset::Web->value)
        ->validate()
        ->ifTrue($isInvalidStripSelectors)
        ->thenInvalid('Expected "web", "email" or a list of CSS selectors, got %s.')
        ->end()
        ->end()
        ->enumNode('images')
        ->enumFqcn(ImageMode::class)
        ->defaultNull()
        ->end()
        ->booleanNode('hard_break')
        ->defaultFalse()
        ->end()
        ->end()
        ->end()
        ->arrayNode('xberg')
        ->canBeEnabled()
        ->validate()
        ->ifTrue($isInvalidXberg)
        ->thenInvalid('Set exactly one of "base_url" and "url_resolver".')
        ->end()
        ->children()
        ->scalarNode('base_url')
        ->defaultNull()
        ->cannotBeEmpty()
        ->end()
        ->scalarNode('url_resolver')
        ->defaultNull()
        ->end()
        ->scalarNode('http_client')
        ->defaultValue('http_client')
        ->cannotBeEmpty()
        ->end()
        ->end()
        ->end()
        ->end();
};
