<?php

namespace App\Domain\Ai\Prompts;

class CollectionCopyPrompt
{
    public static function system(): string
    {
        return "You write short collection landing-page copy for e-commerce stores. ".
            "Two paragraphs max. Friendly, energetic. Output Markdown only.";
    }

    public static function user(array $input): string
    {
        $title = $input['title'] ?? 'New collection';
        $vibe = $input['vibe'] ?? '';

        return "Collection title: $title\nVibe / brand voice: $vibe\nWrite the description.";
    }
}
