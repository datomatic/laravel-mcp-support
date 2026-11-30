<?php

declare(strict_types=1);

use Datomatic\LaravelMcpSupport\AuditLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;

it('does not log when the audit log is disabled', function (): void {
    Log::spy();

    AuditLog::record('test-mcp', 'some_tool', new Request(['a' => 1]), fn (): Response => Response::text('ok'));

    Log::shouldNotHaveReceived('channel');
});

it('logs successful calls with the arguments and outcome', function (): void {
    config(['test-mcp.audit_log.enabled' => true]);

    $logger = Mockery::spy();
    Log::shouldReceive('channel')->andReturn($logger);

    AuditLog::record('test-mcp', 'some_tool', new Request(['a' => 1]), fn (): Response => Response::text('ok'));

    $logger->shouldHaveReceived('info')->withArgs(fn (string $message, array $context): bool => $message === 'test-mcp tool call'
        && $context['tool'] === 'some_tool'
        && $context['arguments'] === ['a' => 1]
        && $context['outcome'] === 'ok'
        && $context['error'] === null);
});

it('logs error responses with their message', function (): void {
    config(['test-mcp.audit_log.enabled' => true]);

    $logger = Mockery::spy();
    Log::shouldReceive('channel')->andReturn($logger);

    AuditLog::record('test-mcp', 'some_tool', new Request, fn (): Response => Response::error('Nope.'));

    $logger->shouldHaveReceived('info')->withArgs(fn (string $message, array $context): bool => $context['outcome'] === 'error'
        && $context['error'] === 'Nope.');
});

it('logs and rethrows validation errors', function (): void {
    config(['test-mcp.audit_log.enabled' => true]);

    $logger = Mockery::spy();
    Log::shouldReceive('channel')->andReturn($logger);

    expect(fn (): Response => AuditLog::record('test-mcp', 'some_tool', new Request, function (): never {
        throw ValidationException::withMessages(['a' => 'Invalid.']);
    }))->toThrow(ValidationException::class);

    $logger->shouldHaveReceived('info')->withArgs(fn (string $message, array $context): bool => $context['outcome'] === 'invalid');
});
