<?php

namespace App\Domain\Storefront;

final class SectionTypes
{
    public static function all(): array
    {
        return [
            'hero' => [
                'label' => 'Hero',
                'icon' => 'image',
                'category' => 'header',
                'defaults' => [
                    'settings' => [
                        'heading' => 'Welcome to our store',
                        'subheading' => 'Discover our latest collection',
                        'cta_label' => 'Shop now',
                        'cta_url' => '/collections/all',
                        'image_url' => null,
                        'alignment' => 'center',
                        'overlay_opacity' => 30,
                        'height' => 'medium',
                    ],
                    'blocks' => [],
                ],
                'allows_blocks' => false,
            ],
            'rich_text' => [
                'label' => 'Rich text',
                'icon' => 'type',
                'category' => 'content',
                'defaults' => [
                    'settings' => [
                        'content' => '<p>Write something inspiring here.</p>',
                        'max_width' => 'medium',
                        'alignment' => 'left',
                    ],
                    'blocks' => [],
                ],
                'allows_blocks' => false,
            ],
            'featured_collection' => [
                'label' => 'Featured collection',
                'icon' => 'grid',
                'category' => 'commerce',
                'defaults' => [
                    'settings' => [
                        'heading' => 'Featured',
                        'collection_id' => null,
                        'columns' => 4,
                        'limit' => 8,
                        'show_price' => true,
                        'show_vendor' => false,
                    ],
                    'blocks' => [],
                ],
                'allows_blocks' => false,
            ],
            'product_grid' => [
                'label' => 'Product grid',
                'icon' => 'package',
                'category' => 'commerce',
                'defaults' => [
                    'settings' => [
                        'heading' => 'All products',
                        'columns' => 4,
                        'limit' => 12,
                        'sort' => 'created_desc',
                    ],
                    'blocks' => [],
                ],
                'allows_blocks' => false,
            ],
            'image_with_text' => [
                'label' => 'Image with text',
                'icon' => 'layout',
                'category' => 'content',
                'defaults' => [
                    'settings' => [
                        'image_url' => null,
                        'image_side' => 'left',
                        'heading' => 'A story worth telling',
                        'body' => 'Tell your brand story here.',
                        'cta_label' => null,
                        'cta_url' => null,
                    ],
                    'blocks' => [],
                ],
                'allows_blocks' => false,
            ],
            'testimonials' => [
                'label' => 'Testimonials',
                'icon' => 'message-square',
                'category' => 'social-proof',
                'defaults' => [
                    'settings' => ['heading' => 'What our customers say', 'layout' => 'carousel'],
                    'blocks' => [
                        ['quote' => 'Best store ever!', 'author' => 'Happy Customer', 'avatar_url' => null],
                    ],
                ],
                'allows_blocks' => true,
                'block_defaults' => ['quote' => 'New testimonial', 'author' => 'Customer', 'avatar_url' => null],
                'max_blocks' => 12,
            ],
            'newsletter' => [
                'label' => 'Newsletter signup',
                'icon' => 'mail',
                'category' => 'marketing',
                'defaults' => [
                    'settings' => [
                        'heading' => 'Join our newsletter',
                        'subheading' => 'Get 10% off your first order',
                        'cta_label' => 'Subscribe',
                        'placeholder' => 'your@email.com',
                    ],
                    'blocks' => [],
                ],
                'allows_blocks' => false,
            ],
            'faq' => [
                'label' => 'FAQ',
                'icon' => 'help-circle',
                'category' => 'content',
                'defaults' => [
                    'settings' => ['heading' => 'Frequently asked questions'],
                    'blocks' => [
                        ['question' => 'How long does shipping take?', 'answer' => '3–5 business days.'],
                    ],
                ],
                'allows_blocks' => true,
                'block_defaults' => ['question' => 'Your question?', 'answer' => 'Your answer.'],
                'max_blocks' => 30,
            ],
            'spacer' => [
                'label' => 'Spacer',
                'icon' => 'minus',
                'category' => 'layout',
                'defaults' => [
                    'settings' => ['height' => 60],
                    'blocks' => [],
                ],
                'allows_blocks' => false,
            ],
            'custom_html' => [
                'label' => 'Custom HTML',
                'icon' => 'code',
                'category' => 'advanced',
                'defaults' => [
                    'settings' => ['html' => '<!-- Your HTML here -->'],
                    'blocks' => [],
                ],
                'allows_blocks' => false,
            ],
        ];
    }

    public static function exists(string $type): bool
    {
        return array_key_exists($type, self::all());
    }

    public static function defaults(string $type): array
    {
        return self::all()[$type]['defaults'] ?? throw new \InvalidArgumentException("Unknown section type: {$type}");
    }

    public static function allowsBlocks(string $type): bool
    {
        return self::all()[$type]['allows_blocks'] ?? false;
    }

    public static function maxBlocks(string $type): int
    {
        return self::all()[$type]['max_blocks'] ?? 0;
    }

    public static function blockDefaults(string $type): array
    {
        return self::all()[$type]['block_defaults'] ?? [];
    }
}
