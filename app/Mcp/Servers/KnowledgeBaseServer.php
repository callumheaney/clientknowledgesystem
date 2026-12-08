<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\Client\GetGuide;
use App\Mcp\Tools\Client\ListGuides;
use App\Mcp\Tools\Client\SearchGuides;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Version;

#[Version('1.0.0')]
#[Instructions(<<<'TXT'
This server gives read-only access to the user's organisation knowledge base: how-to guides and documentation written for them by their web/IT provider.

When the user asks how to do something with their website, email, hosting or other services, search the knowledge base first with search-guides, then read the most relevant guide in full with get-guide before answering. Use list-guides to see everything available.

Answer from the guides, quote steps accurately, and link to the guide's URL so the user can open it. If nothing relevant exists, say so rather than guessing.
TXT)]
class KnowledgeBaseServer extends Server
{
    protected function boot(): void
    {
        $this->name = (string) config('brand.mcp_name');
    }

    protected array $tools = [
        SearchGuides::class,
        ListGuides::class,
        GetGuide::class,
    ];
}
