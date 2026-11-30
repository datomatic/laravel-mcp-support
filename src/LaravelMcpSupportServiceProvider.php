<?php

declare(strict_types=1);

namespace Datomatic\LaravelMcpSupport;

use Datomatic\LaravelMcpSupport\Bridge\McpAccessTokenRepository;
use Datomatic\LaravelMcpSupport\Bridge\McpRefreshTokenRepository;
use Datomatic\LaravelMcpSupport\Http\Controllers\DedupedOAuthRegisterController;
use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Server\Http\Controllers\OAuthRegisterController;
use Laravel\Passport\Bridge\AccessTokenRepository;
use Laravel\Passport\Bridge\RefreshTokenRepository;
use Laravel\Passport\ClientRepository;
use Override;

class LaravelMcpSupportServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/mcp-support.php', 'mcp-support');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/mcp-support.php' => config_path('mcp-support.php'),
            ], 'mcp-support-config');
        }

        $this->registerOAuthClientDeduplication();
        $this->registerOAuthTokenLifetimes();
    }

    private function registerOAuthClientDeduplication(): void
    {
        if (config('mcp-support.dedupe_oauth_clients') !== true) {
            return;
        }

        if (! class_exists(ClientRepository::class)) {
            return;
        }

        $this->app->bind(OAuthRegisterController::class, DedupedOAuthRegisterController::class);
    }

    private function registerOAuthTokenLifetimes(): void
    {
        if (! class_exists(AccessTokenRepository::class)) {
            return;
        }

        if (config('mcp-support.oauth_token_ttl') !== null) {
            $this->app->bind(AccessTokenRepository::class, McpAccessTokenRepository::class);
        }

        if (config('mcp-support.oauth_refresh_token_ttl') !== null) {
            $this->app->bind(RefreshTokenRepository::class, McpRefreshTokenRepository::class);
        }
    }
}
