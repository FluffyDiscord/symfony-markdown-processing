<?php

namespace FluffyDiscord\MarkdownProcessing\Converter;

enum ImageMode: string
{
    case Drop = 'drop';
    case Alt = 'alt';
    case Keep = 'keep';
}
