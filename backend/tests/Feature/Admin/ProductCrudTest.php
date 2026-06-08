<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Support\StoreContext;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    private function asAcmeOwner(): User
    {
        $user = User::where('email', 'owner@acme.test')->first();
        Sanctum::actingAs($user);

        return $user;
    }

    private function asDemoOwner(): User
    {
        $user = User::where('email', 'owner@demo.test')->first();
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_user_can_list_products(): void
    {
        $this->asAcmeOwner();

        $response = $this->withHeader('X-Store-Slug', 'acme')
            ->getJson('/api/admin/products');

        $response->assertOk()->assertJsonStructure(['data', 'meta']);
    }

    public function test_user_can_create_product_with_variants(): void
    {
        $this->asAcmeOwner();

        $response = $this->withHeader('X-Store-Slug', 'acme')->postJson('/api/admin/products', [
            'title' => 'Hand-woven cotton tote',
            'description' => 'A lovely bag.',
            'price_cents' => 4500,
            'inventory_quantity' => 10,
            'images' => [['url' => 'https://example.com/tote.jpg', 'alt_text' => 'Tote']],
            'options' => [['name' => 'Color', 'values' => ['Red', 'Blue']]],
            'variants' => [
                ['price_cents' => 4500, 'option1' => 'Red', 'inventory_quantity' => 5],
                ['price_cents' => 4500, 'option1' => 'Blue', 'inventory_quantity' => 5],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Hand-woven cotton tote')
            ->assertJsonPath('data.handle', 'hand-woven-cotton-tote');
    }

    public function test_handle_is_auto_generated_from_title(): void
    {
        $this->asAcmeOwner();

        $r = $this->withHeader('X-Store-Slug', 'acme')->postJson('/api/admin/products', [
            'title' => 'Hello World',
            'price_cents' => 1000,
        ]);

        $r->assertCreated()->assertJsonPath('data.handle', 'hello-world');
    }

    public function test_product_validation_errors_are_returned(): void
    {
        $this->asAcmeOwner();

        $r = $this->withHeader('X-Store-Slug', 'acme')->postJson('/api/admin/products', [
            'title' => 'X',
            'price_cents' => -1,
        ]);

        $r->assertStatus(422)->assertJsonValidationErrors(['title', 'price_cents']);
    }

    public function test_user_cannot_see_other_store_products(): void
    {
        $acme = Store::where('slug', 'acme')->first();
        $demo = Store::where('slug', 'demo')->first();

        StoreContext::run($acme, function () use ($acme) {
            Product::create([
                'store_id' => $acme->id,
                'title' => 'Acme Tote',
                'handle' => 'acme-tote',
                'price_cents' => 5000,
                'status' => 'active',
            ]);
        });

        $acmeProductId = Product::withoutGlobalScopes()->where('handle', 'acme-tote')->value('id');

        $this->asDemoOwner();

        $r = $this->withHeader('X-Store-Slug', 'demo')->getJson("/api/admin/products/{$acmeProductId}");
        $r->assertNotFound();

        $r2 = $this->withHeader('X-Store-Slug', 'demo')->getJson('/api/admin/products');
        $r2->assertOk()->assertJsonCount(0, 'data');
    }
}
