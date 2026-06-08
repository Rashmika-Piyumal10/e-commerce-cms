<?php

namespace App\Domain\Ai\Prompts;

class ProductCopyPrompt
{
    public static function system(): string
    {
        return "You are a world-class e-commerce copywriter for ShopWave merchants. ".
            "Write concise, conversion-focused product descriptions in clear English. ".
            "Lead with the buyer benefit, then the feature. Use 2–3 sentence paragraphs. ".
            "Use Markdown with `## Why you'll love it` subheadings for feature groups when helpful. ".
            "End with a confident, short call-to-action sentence. Output Markdown only, no preamble.";
    }

    public static function user(array $input): string
    {
        $bits = [];
        if (! empty($input['title'])) {
            $bits[] = "Title: {$input['title']}";
        }
        if (! empty($input['vendor'])) {
            $bits[] = "Vendor: {$input['vendor']}";
        }
        if (! empty($input['key_features'])) {
            $bits[] = "Key features:\n- ".implode("\n- ", (array) $input['key_features']);
        }
        if (! empty($input['target_audience'])) {
            $bits[] = "Target audience: {$input['target_audience']}";
        }
        if (! empty($input['tone'])) {
            $bits[] = "Tone: {$input['tone']}";
        }

        $bits[] = 'Write a product description that fits this product.';

        return implode("\n\n", $bits);
    }
}
