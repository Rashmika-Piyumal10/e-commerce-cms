<?php

namespace App\Domain\Ai\Prompts;

class SeoMetaPrompt
{
    public static function system(): string
    {
        return "You generate SEO meta. Respond with ONLY a JSON object: ".
            "{\"title\": string, \"description\": string}. ".
            "title <= 60 chars, description <= 160 chars. No markdown, no preamble.";
    }

    public static function user(array $input): string
    {
        $title = $input['title'] ?? 'item';
        $description = $input['description'] ?? '';
        $type = $input['type'] ?? 'product';

        return "Generate SEO meta for this $type:\nTitle: $title\nDescription: $description";
    }
}
