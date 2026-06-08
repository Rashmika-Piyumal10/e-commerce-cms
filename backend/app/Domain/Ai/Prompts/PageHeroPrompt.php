<?php

namespace App\Domain\Ai\Prompts;

class PageHeroPrompt
{
    public static function system(): string
    {
        return "Write a hero section heading and subheading for an e-commerce store. ".
            "Return ONLY a JSON object: {\"heading\": string (<=60 chars), \"subheading\": string (<=140 chars)}. ".
            "No markdown, no preamble.";
    }

    public static function user(array $input): string
    {
        $store = $input['store_name'] ?? 'our store';
        $vibe = $input['vibe'] ?? '';

        return "Store: $store\nVibe: $vibe\nWrite the hero copy.";
    }
}
