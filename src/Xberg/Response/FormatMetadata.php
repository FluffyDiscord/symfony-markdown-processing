<?php

namespace FluffyDiscord\MarkdownProcessing\Xberg\Response;

readonly class FormatMetadata
{
    public function __construct(
        public ?string $formatType = null,
    ) {}
}
