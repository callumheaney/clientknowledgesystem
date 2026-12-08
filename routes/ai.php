<?php

use App\Http\Middleware\EnsureAdminMcpAccess;
use App\Http\Middleware\EnsureClientMcpAccess;
use App\Mcp\Servers\AdminServer;
use App\Mcp\Servers\KnowledgeBaseServer;
use Laravel\Mcp\Facades\Mcp;

// OAuth discovery + dynamic client registration, so MCP clients such as
// Claude.ai custom connectors can sign in with the normal email-code login.
Mcp::oauthRoutes();

// Read-only knowledge base for clients (opt-in under Settings).
Mcp::web('/mcp', KnowledgeBaseServer::class)
    ->middleware(['auth:api', EnsureClientMcpAccess::class, 'throttle:120,1'])
    ->name('mcp.client');

// Create and edit guides with AI (admins only).
Mcp::web('/mcp/admin', AdminServer::class)
    ->middleware(['auth:api', EnsureAdminMcpAccess::class, 'throttle:240,1'])
    ->name('mcp.admin');
