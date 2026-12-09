<?php

namespace FluffyDiscord\MarkdownProcessing\Xberg;

class XbergUnavailableException extends \RuntimeException
{
    public static function forFile(string $fileName, \Throwable $previous): self
    {
        return new self(sprintf('Xberg did not answer for "%s".', $fileName), 0, $previous);
    }
}
