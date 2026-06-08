<?php

namespace App\Domain\Ai\Prompts;

class ProductDraftPrompt
{
    public static function system(): string
    {
        return "You generate a single complete product draft for an e-commerce store. ".
            "Respond with ONLY a single JSON object (no preamble, no markdown fences). ".
            "Keys required: ".
            "title (string, 3-80 chars), ".
            "description (string, Markdown allowed, 50-600 chars; lead with the benefit, then features; use a short '## Why you\\'ll love it' bullet list when natural; end with a confident one-line CTA), ".
            "vendor (string, 1-60 chars; invent a plausible one if none given), ".
            "price_cents (integer, realistic for the product category, in cents), ".
            "compare_at_price_cents (integer or null), ".
            "inventory_quantity (integer, 5-200), ".
            "sku (string, 3-30 chars, lowercase letters/digits/hyphens, derived from the title), ".
            "weight_grams (integer or null), ".
            "seo_title (string, <=60 chars), ".
            "seo_description (string, <=160 chars). ".
            "Output one JSON object only.";
    }

    public static function user(array $input): string
    {
        $brief = $input['hint'] ?? $input['title'] ?? 'a useful retail product';
        $vibe = ! empty($input['vibe']) ? "\nBrand vibe: {$input['vibe']}" : '';
        $currency = $input['currency'] ?? 'LKR';

        return "Product brief: {$brief}{$vibe}\nTarget currency: {$currency}\nGenerate the product draft as JSON.";
    }
}
