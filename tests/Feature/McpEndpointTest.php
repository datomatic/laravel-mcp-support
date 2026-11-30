<?php

declare(strict_types=1);

use Datomatic\LaravelMcpSupport\McpEndpoint;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Server;

it('defines a fallback gate that denies access outside the local environment', function (): void {
    McpEndpoint::defineFallbackGate('access-test-mcp');

    expect(Gate::has('access-test-mcp'))->toBeTrue()
        ->and(Gate::allows('access-test-mcp'))->toBeFalse();
});

it('allows access in the local environment through the fallback gate', function (): void {
    app()->detectEnvironment(fn (): string => 'local');

    McpEndpoint::defineFallbackGate('access-test-mcp');

    expect(Gate::allows('access-test-mcp'))->toBeTrue();
});

it('keeps a gate already defined by the host application', function (): void {
    Gate::define('access-test-mcp', static fn (mixed $user = null): bool => true);

    McpEndpoint::defineFallbackGate('access-test-mcp');

    expect(Gate::allows('access-test-mcp'))->toBeTrue();
});

it('does not define a gate when it is disabled', function (): void {
    McpEndpoint::defineFallbackGate(null);

    expect(Gate::abilities())->toBeEmpty();
});

it('registers the server route with the middleware and the gate', function (): void {
    McpEndpoint::register('test-mcp', TestServer::class, ['auth:sanctum'], 'access-test-mcp');

    $route = Route::getRoutes()->match(request()->create('/test-mcp', 'POST'));

    expect($route->gatherMiddleware())->toContain('auth:sanctum', 'can:access-test-mcp');
});

it('registers the server route without a gate when it is disabled', function (): void {
    McpEndpoint::register('test-mcp', TestServer::class, [], null);

    $route = Route::getRoutes()->match(request()->create('/test-mcp', 'POST'));

    expect($route->gatherMiddleware())->not->toContain('can:');
});

class TestServer extends Server {}
