<?php

namespace App\Providers;

use App\Domain\Ai\AiClient;
use App\Infrastructure\Anthropic\AnthropicClient;
use App\Infrastructure\Anthropic\FakeAiClient;
use Illuminate\Support\ServiceProvider;

class AiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AiClient::class, function () {
            $driver = config('shopwave.ai.driver', 'fake');
            if ($driver === 'anthropic') {
                $key = config('shopwave.ai.api_key');
                if (! $key) {
                    return new FakeAiClient;
                }

                return new AnthropicClient($key, config('shopwave.ai.model'));
            }

            return new FakeAiClient;
        });
    }
}
