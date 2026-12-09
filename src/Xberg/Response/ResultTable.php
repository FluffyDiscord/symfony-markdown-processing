<?php

namespace FluffyDiscord\MarkdownProcessing\Xberg\Response;

readonly class ResultTable
{
    /**
     * @param list<list<string|int|float|bool|null>> $cells
     */
    public function __construct(
        public array $cells = [],
    ) {}
}
