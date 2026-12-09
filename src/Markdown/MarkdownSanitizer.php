<?php

namespace FluffyDiscord\MarkdownProcessing\Markdown;

class MarkdownSanitizer
{
    private const string CODE_SEGMENT_PATTERN = '/(```[\s\S]*?```|~~~[\s\S]*?~~~|``[^`]*``|`[^`\n]*`)/';

    private const string SCRIPT_OR_STYLE_BLOCK_PATTERN = '#<(script|style)\b[^>]*>[\s\S]*?(?:</\1\s*>|$)#i';

    private const string DANGEROUS_TAG_PATTERN = '#</?(iframe|object|embed|base|meta|link|form|svg|math)\b[^>]*>#i';

    private const string EVENT_HANDLER_ATTRIBUTE_PATTERN = '#[\s/]on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i';

    private const string JAVASCRIPT_URI_PATTERN = '#((?:href|src)\s*=\s*["\']?)\s*javascript:#i';

    public function sanitize(string $markdown): string
    {
        $segments = preg_split(self::CODE_SEGMENT_PATTERN, $markdown, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($segments === false) {
            return $markdown;
        }

        $result = '';

        foreach ($segments as $index => $segment) {
            $isPreservedCode = ($index % 2) === 1;
            $result .= $isPreservedCode ? $segment : $this->stripActiveHtml($segment);
        }

        return $result;
    }

    private function stripActiveHtml(string $prose): string
    {
        $withoutScriptBlocks = preg_replace(self::SCRIPT_OR_STYLE_BLOCK_PATTERN, '', $prose) ?? $prose;
        $withoutDangerousTags = preg_replace(self::DANGEROUS_TAG_PATTERN, '', $withoutScriptBlocks) ?? $withoutScriptBlocks;
        $withoutEventHandlers = preg_replace(self::EVENT_HANDLER_ATTRIBUTE_PATTERN, '', $withoutDangerousTags) ?? $withoutDangerousTags;

        return preg_replace(self::JAVASCRIPT_URI_PATTERN, '$1#', $withoutEventHandlers) ?? $withoutEventHandlers;
    }
}
