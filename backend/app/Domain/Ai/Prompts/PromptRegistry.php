<?php

namespace App\Domain\Ai\Prompts;

class PromptRegistry
{
    public const MAP = [
        'product_copy' => ProductCopyPrompt::class,
        'seo_meta' => SeoMetaPrompt::class,
        'collection_copy' => CollectionCopyPrompt::class,
        'page_hero' => PageHeroPrompt::class,
        'product_draft' => ProductDraftPrompt::class,
        'sample_products' => SampleProductsPrompt::class,
    ];

    public static function exists(string $kind): bool
    {
        return array_key_exists($kind, self::MAP);
    }

    public static function classFor(string $kind): string
    {
        return self::MAP[$kind] ?? throw new \InvalidArgumentException("Unknown prompt kind: {$kind}");
    }
}
