<?php

namespace Database\Seeders;

use App\Http\Controllers\Auth\RegisterController;
use App\Models\Page;
use App\Models\Plan;
use App\Models\Section;
use App\Models\Store;
use App\Models\Theme;
use App\Models\User;
use App\Support\StoreContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        Plan::query()->updateOrCreate(['code' => 'free'], [
            'name' => 'Free',
            'monthly_price_cents' => 0,
            'currency' => 'LKR',
            'product_limit' => 50,
            'ai_credits' => 100,
            'custom_domain_allowed' => false,
            'features' => ['support' => 'community'],
        ]);

        Plan::query()->updateOrCreate(['code' => 'pro'], [
            'name' => 'Pro',
            'monthly_price_cents' => 500000,
            'currency' => 'LKR',
            'product_limit' => 100000,
            'ai_credits' => 5000,
            'custom_domain_allowed' => true,
            'features' => ['support' => 'priority', 'analytics' => true],
        ]);

        $this->createStore('acme', 'Acme Goods', 'owner@acme.test');
        $this->createStore('demo', 'Demo Shop', 'owner@demo.test');
    }

    private function createStore(string $slug, string $name, string $email): void
    {
        $user = User::query()->updateOrCreate(['email' => $email], [
            'name' => ucfirst(explode('@', $email)[0]).' Owner',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $store = Store::query()->updateOrCreate(['slug' => $slug], [
            'name' => $name,
            'plan_code' => 'free',
            'owner_id' => $user->id,
            'active' => true,
            'currency' => 'LKR',
            'country' => 'LK',
            'timezone' => 'Asia/Colombo',
        ]);

        $user->stores()->syncWithoutDetaching([
            $store->id => ['role' => 'owner', 'accepted_at' => now()],
        ]);

        StoreContext::run($store, function () use ($store, $name) {
            Theme::query()->updateOrCreate(['store_id' => $store->id], [
                'name' => 'Default',
                'tokens' => RegisterController::defaultTokens(),
                'published' => true,
            ]);

            $home = Page::query()->updateOrCreate(
                ['store_id' => $store->id, 'slug' => 'home'],
                [
                    'title' => 'Home',
                    'status' => 'published',
                    'published_at' => now(),
                    'is_home' => true,
                ],
            );

            if (! $home->sections()->exists()) {
                Section::create([
                    'page_id' => $home->id,
                    'type' => 'hero',
                    'position' => 0,
                    'settings' => [
                        'heading' => 'Welcome to '.$name,
                        'subheading' => 'A multi-tenant ShopWave demo store.',
                        'image_url' => null,
                        'cta_label' => 'Shop now',
                        'cta_link' => '/products',
                        'alignment' => 'center',
                        'overlay_opacity' => 30,
                        'height' => 'medium',
                    ],
                ]);
            }
        });
    }
}
