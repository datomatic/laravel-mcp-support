<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | OAuth Client Deduplication
    |--------------------------------------------------------------------------
    |
    | MCP clients doing OAuth (via Mcp::oauthRoutes()) register a new Passport
    | client on every connection, since the loopback redirect URI they use
    | changes each run even though the client name stays the same. When
    | enabled, the existing Passport client for a given name is reused and its
    | redirect URI updated in place. Shared by every MCP server of the app.
    | Requires Laravel Passport; ignored otherwise.
    |
    */

    'dedupe_oauth_clients' => env('MCP_DEDUPE_OAUTH_CLIENTS', true),

    /*
    |--------------------------------------------------------------------------
    | OAuth Token Lifetimes
    |--------------------------------------------------------------------------
    |
    | Passport's Passport::tokensExpireIn()/refreshTokensExpireIn() are
    | app-wide and affect every Passport client, not just MCP clients. Set
    | these (in minutes) to override the access/refresh token lifetime only
    | for tokens issued with the "mcp:use" scope, i.e. tokens obtained
    | through Mcp::oauthRoutes(). Leave null to keep Passport's app-wide
    | lifetime. Requires Laravel Passport; ignored otherwise.
    |
    */

    'oauth_token_ttl' => env('MCP_OAUTH_TOKEN_TTL'),

    'oauth_refresh_token_ttl' => env('MCP_OAUTH_REFRESH_TOKEN_TTL'),

];
