<?php

declare(strict_types=1);

namespace Datomatic\LaravelMcpSupport;

use Closure;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;

use function hrtime;
use function round;

class AuditLog
{
    /**
     * Run a tool call and, when "{$configKey}.audit_log.enabled" is true,
     * record who made it, with which arguments and how it ended on the
     * "{$configKey}.audit_log.channel" logging channel.
     *
     * @param  Closure(): Response  $callback
     */
    public static function record(string $configKey, string $tool, Request $request, Closure $callback): Response
    {
        if (! (bool) config("{$configKey}.audit_log.enabled", false)) {
            return $callback();
        }

        $startedAt = hrtime(true);

        try {
            $response = $callback();
        } catch (ValidationException $validationException) {
            self::write($configKey, $tool, $request, $startedAt, 'invalid', $validationException->getMessage());

            throw $validationException;
        }

        self::write(
            $configKey,
            $tool,
            $request,
            $startedAt,
            $response->isError() ? 'error' : 'ok',
            $response->isError() ? (string) $response->content() : null,
        );

        return $response;
    }

    private static function write(string $configKey, string $tool, Request $request, int|float $startedAt, string $outcome, ?string $error): void
    {
        logger()->channel(config("{$configKey}.audit_log.channel"))->info("{$configKey} tool call", [
            'tool' => $tool,
            'user_id' => $request->user()?->getAuthIdentifier(),
            'arguments' => $request->all(),
            'outcome' => $outcome,
            'error' => $error,
            'duration_ms' => round((hrtime(true) - $startedAt) / 1_000_000, 2),
        ]);
    }
}
