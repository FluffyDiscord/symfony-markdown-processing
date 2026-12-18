<?php

namespace FluffyDiscord\MarkdownProcessing\Markdown;

class MarkdownCleaner
{
    private const string LINE_PARTS_PATTERN = '/^( *)(.*?)( *)$/u';

    private const string HARD_BREAK_SPACES = '  ';

    private const string FENCE_PATTERN = '/^(?:[ \t>]|[*+-][ \t]|\d{1,9}[.)][ \t])*(`{3,}(?!.*`)|~{3,})/';

    private const string STRUCTURE_LINE_PATTERN = '/^[\s>|:+*_=-]+$/';

    private const string FILLER_RUN_PATTERN = '/([._…·=–—\-])\1{3,}/u';

    private const string DECORATIVE_CHARACTERS = '◆◇▪▫•·|–—';

    private const string DECORATION_PATTERN = '/[\s' . self::DECORATIVE_CHARACTERS . ']+/u';

    private const string REPEATED_SEPARATOR_PATTERN = '/(\s[' . self::DECORATIVE_CHARACTERS . '])(\s*[' . self::DECORATIVE_CHARACTERS . '])+/u';

    private const string THEMATIC_BREAK_PATTERN = '/^[*_~=+-]{2,}$/u';

    private const string QUOTE_BREAK_PATTERN = '/^(?:>\s*)+$/';

    private const int MINIMUM_LINE_LENGTH = 2;

    public function clean(string $markdown): string
    {
        $kept = [];
        $openFence = null;
        $isPreviousBlank = false;

        foreach (explode("\n", $markdown) as $line) {
            $fence = $this->findFence($line);

            if ($fence !== null) {
                $openFence = $this->getFenceAfter($openFence, $fence);
                $kept[] = $line;
                $isPreviousBlank = false;

                continue;
            }

            if ($openFence !== null) {
                $kept[] = $line;

                continue;
            }

            $cleaned = $this->cleanProseLine($line);

            if ($cleaned === null) {
                continue;
            }

            $isBlank = $cleaned === '';
            $isRepeatedBlank = $isBlank && $isPreviousBlank;

            if ($isRepeatedBlank) {
                continue;
            }

            $lastIndex = array_key_last($kept);
            $endsBlock = $isBlank && $lastIndex !== null;

            if ($endsBlock) {
                $kept[$lastIndex] = rtrim($kept[$lastIndex], ' ');
            }

            $kept[] = $cleaned;
            $isPreviousBlank = $isBlank;
        }

        return trim(implode("\n", $kept));
    }

    public function collapseFillerRuns(string $markdown): string
    {
        $lines = explode("\n", $markdown);
        $openFence = null;

        foreach ($lines as $index => $line) {
            $fence = $this->findFence($line);

            if ($fence !== null) {
                $openFence = $this->getFenceAfter($openFence, $fence);

                continue;
            }

            if ($openFence === null) {
                $lines[$index] = $this->collapseLineFillerRuns($line);
            }
        }

        return implode("\n", $lines);
    }

    private function cleanProseLine(string $line): ?string
    {
        $collapsedWhitespace = $this->collapseLineWhitespace($line);
        $collapsedFillers = $this->collapseLineFillerRuns($collapsedWhitespace);
        $trimmed = trim($collapsedFillers);

        if ($trimmed === '') {
            return '';
        }

        $isQuoteBreak = preg_match(self::QUOTE_BREAK_PATTERN, $trimmed) === 1;

        if ($isQuoteBreak) {
            return rtrim($collapsedFillers);
        }

        $isDecorativeOnly = $this->isDecorativeOnly($trimmed);

        if ($isDecorativeOnly) {
            return null;
        }

        return preg_replace(self::REPEATED_SEPARATOR_PATTERN, '$1', $collapsedFillers) ?? $collapsedFillers;
    }

    private function collapseLineWhitespace(string $line): string
    {
        $parts = [];
        $isSplit = preg_match(self::LINE_PARTS_PATTERN, $line, $parts) === 1;

        if (!$isSplit) {
            return $line;
        }

        [, $indent, $body, $trailing] = $parts;

        if ($body === '') {
            return '';
        }

        $collapsedBody = preg_replace('/ {2,}/', ' ', $body) ?? $body;
        $isHardBreak = strlen($trailing) >= strlen(self::HARD_BREAK_SPACES);

        return $indent . $collapsedBody . ($isHardBreak ? self::HARD_BREAK_SPACES : '');
    }

    private function collapseLineFillerRuns(string $line): string
    {
        $isStructureLine = preg_match(self::STRUCTURE_LINE_PATTERN, $line) === 1;

        if ($isStructureLine) {
            return $line;
        }

        return preg_replace(self::FILLER_RUN_PATTERN, '$1', $line) ?? $line;
    }

    private function isDecorativeOnly(string $trimmed): bool
    {
        $isThematicBreak = preg_match(self::THEMATIC_BREAK_PATTERN, $trimmed) === 1;

        if ($isThematicBreak) {
            return true;
        }

        $withoutDecoration = trim(preg_replace(self::DECORATION_PATTERN, '', $trimmed) ?? $trimmed);

        return mb_strlen($withoutDecoration) < self::MINIMUM_LINE_LENGTH;
    }

    private function findFence(string $line): ?string
    {
        $matches = [];
        $isFence = preg_match(self::FENCE_PATTERN, $line, $matches) === 1;

        return $isFence ? $matches[1] : null;
    }

    private function getFenceAfter(?string $openFence, string $fence): ?string
    {
        if ($openFence === null) {
            return $fence;
        }

        $closesOpenFence = str_starts_with($fence, $openFence);

        return $closesOpenFence ? null : $openFence;
    }
}
