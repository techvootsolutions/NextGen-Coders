<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use OpenAI\Contracts\ClientContract;
use OpenAI\Client;
use OpenAI;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Override OpenAI client binding to handle missing API key gracefully
        $this->app->singleton(ClientContract::class, function () {
            $apiKey = config('openai.api_key');
            $organization = config('openai.organization');
            $project = config('openai.project');
            $baseUri = config('openai.base_uri');

            // If API key is missing or empty, create a client with a placeholder
            // This will fail gracefully when actually used, rather than breaking the app
            if (empty($apiKey) || !is_string($apiKey)) {
                // Use a placeholder key - will fail when actually making API calls
                // but allows the app to boot without errors
                $apiKey = 'placeholder-key-please-set-openai-api-key-in-env';
            }

            $client = OpenAI::factory()
                ->withApiKey($apiKey);

            if ($organization !== null && is_string($organization)) {
                $client->withOrganization($organization);
            }

            if (is_string($project)) {
                $client->withProject($project);
            }

            if (is_string($baseUri)) {
                $client->withBaseUri($baseUri);
            }

            $client->withHttpClient(new \GuzzleHttp\Client([
                'timeout' => config('openai.request_timeout', 30)
            ]));

            return $client->make();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
