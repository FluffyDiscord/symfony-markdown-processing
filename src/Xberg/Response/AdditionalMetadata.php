<?php

namespace FluffyDiscord\MarkdownProcessing\Xberg\Response;

readonly class AdditionalMetadata
{
    public function __construct(
        public ?string $hiddenSheets = null,
    ) {}
}
