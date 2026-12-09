<?php

namespace FluffyDiscord\MarkdownProcessing\Xberg\Response;

readonly class ResultMetadata
{
    public function __construct(
        public FormatMetadata     $format = new FormatMetadata(),
        public AdditionalMetadata $additional = new AdditionalMetadata(),
    ) {}
}
