<?php

namespace FluffyDiscord\MarkdownProcessing\Xberg\Response;

readonly class ExtractResult
{
    /**
     * @param list<ResultPage>  $pages
     * @param list<ResultTable> $tables
     */
    public function __construct(
        public string         $content = '',
        public ResultMetadata $metadata = new ResultMetadata(),
        public array          $pages = [],
        public array          $tables = [],
    ) {}
}
