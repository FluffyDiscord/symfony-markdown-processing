<?php

namespace FluffyDiscord\MarkdownProcessing\Selector;

trait SelectorGroupTrait
{
    /**
     * @return list<string>
     */
    abstract public function getSelectors(): array;

    /**
     * @return list<string>
     */
    public static function combine(self ...$groups): array
    {
        $selectors = [];

        foreach ($groups as $group) {
            $selectors = [...$selectors, ...$group->getSelectors()];
        }

        return $selectors;
    }
}
