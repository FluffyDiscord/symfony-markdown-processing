<?php

namespace FluffyDiscord\MarkdownProcessing\Markdown;

use League\CommonMark\Extension\CommonMark\Node\Inline\Code;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Node\Block\AbstractBlock;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Node;
use League\CommonMark\Parser\MarkdownParser;

class MarkdownPlainText
{
    private readonly MarkdownParser $parser;

    public function __construct(MarkdownEnvironment $environment)
    {
        $this->parser = $environment->createParser();
    }

    public function toPlainText(string $markdown): string
    {
        $document = $this->parser->parse($markdown);
        $plainText = '';

        foreach ($document->iterator() as $node) {
            $startsLine = $node instanceof AbstractBlock || $node instanceof Newline;
            $hasText = $plainText !== '';
            $isLineBreak = $startsLine && $hasText;

            if ($isLineBreak) {
                $plainText .= "\n";
            }

            $isLiteral = $node instanceof Text || $node instanceof Code;

            if (!$isLiteral) {
                continue;
            }

            $isImageText = $this->hasImageAncestor($node);

            if ($isImageText) {
                continue;
            }

            $plainText .= $node->getLiteral();
        }

        $withoutSpaceRuns = preg_replace('/[ \t]+/u', ' ', $plainText) ?? $plainText;
        $withoutBlankLines = preg_replace('/\n{2,}/u', "\n", $withoutSpaceRuns) ?? $withoutSpaceRuns;

        return trim($withoutBlankLines);
    }

    private function hasImageAncestor(Node $node): bool
    {
        $parent = $node->parent();

        while ($parent !== null) {
            if ($parent instanceof Image) {
                return true;
            }

            $parent = $parent->parent();
        }

        return false;
    }
}
