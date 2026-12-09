<?php

namespace FluffyDiscord\MarkdownProcessing\Markdown;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Strikethrough\StrikethroughExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Renderer\HtmlRenderer;

class MarkdownEnvironment
{
    private readonly Environment $environment;

    public function __construct()
    {
        $this->environment = new Environment();
        $this->environment->addExtension(new CommonMarkCoreExtension());
        $this->environment->addExtension(new StrikethroughExtension());
        $this->environment->addExtension(new TableExtension());
    }

    public function createParser(): MarkdownParser
    {
        return new MarkdownParser($this->environment);
    }

    public function createHtmlRenderer(): HtmlRenderer
    {
        return new HtmlRenderer($this->environment);
    }
}
