<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\Admin\CreateCollection;
use App\Mcp\Tools\Admin\CreateGuide;
use App\Mcp\Tools\Admin\DeleteGuide;
use App\Mcp\Tools\Admin\GetAuthoringGuide;
use App\Mcp\Tools\Admin\GetGuide;
use App\Mcp\Tools\Admin\ListCollections;
use App\Mcp\Tools\Admin\ListGuides;
use App\Mcp\Tools\Admin\ListOrganisations;
use App\Mcp\Tools\Admin\SearchGuides;
use App\Mcp\Tools\Admin\UpdateCollection;
use App\Mcp\Tools\Admin\UpdateGuide;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Version;

#[Version('1.0.0')]
#[Instructions(<<<'TXT'
Admin access to the client knowledge base: write and maintain the guides clients see.

How content is organised:
- Organisations are clients. Each has contacts who log in to read guides.
- Collections are sidebar sections (e.g. "Website", "Email"). A collection is shared with one or more organisations; only those organisations see it.
- Guides are pages inside a collection. They can be nested under a parent guide, and are either "draft" (hidden) or "published" (visible to clients).

Workflow for writing a guide:
1. Call get-authoring-guide once to learn the formatting (hints, tabs, steppers, code blocks).
2. Call list-collections to find the right collection (and which organisations will see it). Create one with create-collection if none fits.
3. Check for an existing guide on the topic with search-guides to avoid duplicates; update it with update-guide if it exists.
4. Create the guide with create-guide. Leave status as "draft" unless the user asked you to publish.

Every change is saved as a revision the admin can restore from the web backend.
TXT)]
class AdminServer extends Server
{
    protected function boot(): void
    {
        $this->name = config('brand.mcp_name').' (Admin)';
    }

    protected array $tools = [
        GetAuthoringGuide::class,
        ListOrganisations::class,
        ListCollections::class,
        CreateCollection::class,
        UpdateCollection::class,
        ListGuides::class,
        SearchGuides::class,
        GetGuide::class,
        CreateGuide::class,
        UpdateGuide::class,
        DeleteGuide::class,
    ];
}
