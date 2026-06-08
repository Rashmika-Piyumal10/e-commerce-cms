<?php

namespace App\Infrastructure\Anthropic;

use App\Domain\Ai\AiClient;

class FakeAiClient implements AiClient
{
    public function streamMessages(array $messages, ?string $system = null, int $maxTokens = 2048): \Generator
    {
        $text = $this->pickFakeOutput($system, $messages);

        $words = preg_split('/(\s+)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        $inputTokens = max(1, (int) (strlen(json_encode($messages)) / 4));
        $outputTokens = 0;

        foreach ($words as $w) {
            if ($w === '') {
                continue;
            }
            usleep(20_000);
            yield ['type' => 'text', 'text' => $w];
            $outputTokens += max(1, (int) (strlen($w) / 4));
        }

        yield ['type' => 'usage', 'input_tokens' => $inputTokens, 'output_tokens' => $outputTokens];
        yield ['type' => 'done'];
    }

    private function pickFakeOutput(?string $system, array $messages): string
    {
        $sys = strtolower((string) $system);
        $user = strtolower(json_encode($messages));

        // JSON array of products (sample_products)
        if (str_contains($sys, 'json array')) {
            return json_encode($this->fakeProducts(), JSON_UNESCAPED_SLASHES);
        }

        // Single JSON object — product draft (long), seo meta (title+description), page hero (heading+subheading)
        if (str_contains($sys, 'json object')) {
            if (str_contains($sys, 'price_cents') || str_contains($sys, 'product draft')) {
                return json_encode($this->fakeProduct(), JSON_UNESCAPED_SLASHES);
            }
            if (str_contains($sys, 'heading') && str_contains($sys, 'subheading')) {
                return json_encode([
                    'heading' => 'Coffee that wakes you up gently',
                    'subheading' => 'Single-origin beans roasted weekly in Colombo.',
                ], JSON_UNESCAPED_SLASHES);
            }
            // SEO meta default
            return json_encode([
                'title' => 'Hand-woven cotton tote — everyday carry',
                'description' => 'A roomy, reinforced cotton tote for groceries, books, and laptops.',
            ], JSON_UNESCAPED_SLASHES);
        }

        // Default: product_copy style Markdown
        return "Hand-woven from organically grown cotton, this generous tote is built for the everyday hustle. ".
            "## Why you'll love it\n".
            "- Reinforced stitching that survives full grocery hauls\n".
            "- Soft interior pocket for keys and a phone\n".
            "- Folds flat when you're not using it\n\n".
            "Carry it once and it slips into the rotation. A small choice that quietly says \"made with care.\"";
    }

    private function fakeProduct(): array
    {
        return [
            'title' => 'Hand-woven cotton tote bag',
            'description' => "Hand-woven from organically grown cotton, this generous 14L tote is built for the everyday hustle.\n\n## Why you'll love it\n- Reinforced stitching that survives full grocery hauls\n- Soft interior pocket for keys and a phone\n- Folds flat when you're not using it\n\nCarry it once and it slips into the rotation.",
            'vendor' => 'Acme Goods',
            'price_cents' => 4500,
            'compare_at_price_cents' => null,
            'inventory_quantity' => 25,
            'sku' => 'tote-cotton-14l',
            'weight_grams' => 220,
            'seo_title' => 'Hand-woven cotton tote — everyday carry',
            'seo_description' => 'A roomy, reinforced cotton tote for groceries, books, and laptops.',
        ];
    }

    private function fakeProducts(): array
    {
        return [
            $this->fakeProduct(),
            [
                'title' => 'Canvas weekender duffel',
                'description' => 'A wax-canvas duffel sized for a weekend away. **Roomy main compartment**, padded handles, top-zip with brass hardware. Ages with character — looks better after every trip.',
                'vendor' => 'Acme Goods',
                'price_cents' => 9800,
                'compare_at_price_cents' => null,
                'inventory_quantity' => 18,
                'sku' => 'duffel-canvas-wkn',
                'seo_title' => 'Canvas weekender duffel — weekend-ready bag',
                'seo_description' => 'Wax-canvas duffel with padded handles, brass hardware, and a roomy main compartment.',
            ],
            [
                'title' => 'Leather card sleeve',
                'description' => 'Two-pocket leather card sleeve in full-grain vegetable-tanned leather. Slim enough for a front pocket, room for 4–6 cards. Develops a unique patina over time.',
                'vendor' => 'Acme Goods',
                'price_cents' => 2200,
                'compare_at_price_cents' => null,
                'inventory_quantity' => 40,
                'sku' => 'card-sleeve-fg',
                'seo_title' => 'Leather card sleeve — minimalist EDC wallet',
                'seo_description' => 'Slim vegetable-tanned leather card sleeve. Patinas beautifully with everyday use.',
            ],
        ];
    }
}
