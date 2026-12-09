<?php

namespace FluffyDiscord\MarkdownProcessing\Xberg\Response;

readonly class ExtractResponse
{
    /**
     * @param list<ExtractResult> $results
     */
    public function __construct(
        public array $results = [],
    ) {}
}
