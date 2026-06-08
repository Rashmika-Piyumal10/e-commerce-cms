<?php

namespace App\Domain\Ai\Prompts;

class SampleProductsPrompt
{
    public static function system(): string
    {
        return "You generate sample e-commerce product catalogs. ".
            "Respond with ONLY a JSON array (no preamble, no markdown fences). ".
            "Each array element is a JSON object with keys: ".
            "title (string, 3-80 chars, unique within the array), ".
            "description (string, Markdown allowed, 60-300 chars; benefit-first with one short bullet list when natural; ends with a confident CTA), ".
            "vendor (string), ".
            "price_cents (integer, realistic for the category, in cents), ".
            "compare_at_price_cents (integer or null), ".
            "inventory_quantity (integer, 5-200), ".
            "sku (string, lowercase letters/digits/hyphens, derived from the title), ".
            "seo_title (string, <=60 chars), ".
            "seo_description (string, <=160 chars). ".
            "Output a single JSON array. Do NOT wrap in another object.";
    }

    public static function user(array $input): string
    {
        $niche = $input['niche'] ?? 'general retail';
        $count = max(1, min(8, (int) ($input['count'] ?? 5)));
        $currency = $input['currency'] ?? 'LKR';

        return "Niche: {$niche}\nGenerate exactly {$count} unique sample products as a JSON array.\nTarget currency: {$currency}.";
    }
}
