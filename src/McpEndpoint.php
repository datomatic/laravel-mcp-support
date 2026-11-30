<?php

declare(strict_types=1);

namespace Datomatic\LaravelMcpSupport;

use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Mcp\Server;

use function is_string;

class McpEndpoint
{
    /**
     * Define the gate with a local-only fallback, unless the host
     * application already defined it.
     */
    public static function defineFallbackGate(mixed $gate): void
    {
        if (! is_string($gate) || $gate === '' || Gate::has($gate)) {
            return;
        }

        Gate::define($gate, static fn (mixed $user = null): bool => app()->environment('local'));
    }

    /**
     * Register an MCP server over HTTP, protected by the given middleware and,
     * when set, a "can:" middleware for the gate.
     *
     * @param  class-string<Server>  $server
     * @param  array<int, string>  $middleware
     */
    public static function register(string $path, string $server, array $middleware, mixed $gate): void
    {
        if (is_string($gate) && $gate !== '') {
            $middleware[] = "can:{$gate}";
        }

        Mcp::web($path, $server)->middleware($middleware);
    }
}
