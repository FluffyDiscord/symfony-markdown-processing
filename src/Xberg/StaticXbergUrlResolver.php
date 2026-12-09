<?php

namespace FluffyDiscord\MarkdownProcessing\Xberg;

readonly class StaticXbergUrlResolver implements XbergUrlResolverInterface
{
    public function __construct(
        private string $baseUrl,
    ) {}

    #[\Override]
    public function resolve(): string
    {
        return $this->baseUrl;
    }
}
