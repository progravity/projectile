<?php

return [

    /*
    |--------------------------------------------------------------------------
    | AI Connections
    |--------------------------------------------------------------------------
    |
    | Where an app may ask to be sent back to when it registers itself to
    | connect. These are compared exactly, and default to Claude's own
    | callbacks. Claude Code instead listens on this computer, on a port that
    | changes: allow_local_callback accepts http://localhost:<port>/callback.
    |
    */

    'mcp' => [
        'allowed_redirect_uris' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'PROJECTILE_MCP_ALLOWED_REDIRECT_URIS',
            'https://claude.ai/api/mcp/auth_callback,https://claude.com/api/mcp/auth_callback',
        ))))),

        'allow_local_callback' => (bool) env('PROJECTILE_MCP_ALLOW_LOCAL_CALLBACK', true),
    ],

];
