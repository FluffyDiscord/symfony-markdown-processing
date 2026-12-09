<?php

namespace FluffyDiscord\MarkdownProcessing\Xberg;

class XbergExtractionException extends \RuntimeException
{
    public static function forRefusedFile(string $fileName, \Throwable $previous): self
    {
        return new self(sprintf('Xberg could not convert "%s".', $fileName), 0, $previous);
    }
}
