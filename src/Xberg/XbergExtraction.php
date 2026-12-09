<?php

namespace FluffyDiscord\MarkdownProcessing\Xberg;

readonly class XbergExtraction
{
    /**
     * @param list<XbergSheet> $sheets
     */
    public function __construct(
        public string $content,
        public array  $sheets,
    ) {}
}
