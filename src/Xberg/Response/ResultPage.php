<?php

namespace FluffyDiscord\MarkdownProcessing\Xberg\Response;

readonly class ResultPage
{
    /**
     * @param list<ResultTable> $tables
     */
    public function __construct(
        public ?string $sheetName = null,
        public array   $tables = [],
    ) {}
}
