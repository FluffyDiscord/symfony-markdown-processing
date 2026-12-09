<?php

namespace FluffyDiscord\MarkdownProcessing\Xberg;

readonly class XbergSheet
{
    /**
     * @param list<list<list<string>>> $tables
     */
    public function __construct(
        public ?string $name,
        public bool    $hidden,
        public array   $tables,
    ) {}
}
