<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\Admin\AddContact;
use App\Mcp\Tools\Admin\CreateCollection;
use App\Mcp\Tools\Admin\CreateGuide;
use App\Mcp\Tools\Admin\CreateOrganisation;
use App\Mcp\Tools\Admin\DeleteCollection;
use App\Mcp\Tools\Admin\DeleteGuide;
use App\Mcp\Tools\Admin\GetAuthoringGuide;
use App\Mcp\Tools\Admin\GetGuide;
use App\Mcp\Tools\Admin\GetOrganisation;
use App\Mcp\Tools\Admin\ListCollections;
use App\Mcp\Tools\Admin\ListGuides;
use App\Mcp\Tools\Admin\ListImages;
use App\Mcp\Tools\Admin\ListOrganisations;
use App\Mcp\Tools\Admin\RemoveContact;
use App\Mcp\Tools\Admin\SearchGuides;
use App\Mcp\Tools\Admin\UpdateCollection;
use App\Mcp\Tools\Admin\UpdateGuide;
use App\Mcp\Tools\Admin\UpdateOrganisation;
use App\Mcp\Tools\Admin\UploadImage;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Version;

#[Version('1.2.0')]
#[Instructions(<<<'TXT'
Admin access to the client knowledge base: set up client organisations and their contacts, and write and maintain the guides (articles) they see.

How content is organised:
- Organisations are clients. Each has contacts: the people who sign in (with their email address and an emailed code) to read guides.
- Collections are sidebar sections (e.g. "Website", "Email"). A collection is shared with one or more organisations; only those organisations see it.
- Guides are pages inside a collection. They can be nested under a parent guide, and are either "draft" (hidden) or "published" (visible to clients).

Setting up a new client:
1. Check list-organisations so you don't create a duplicate.
2. create-organisation with their name, any brand colour/logo, the collection_ids they should see and their contacts. Nothing is emailed to contacts; tell the user the sign-in address from the result.
3. Add people later with add-contact; share more collections with update-organisation (add_collection_ids).

Workflow for writing a guide:
1. Call get-authoring-guide once to learn the formatting (hints, tabs, steppers, code blocks).
2. Call list-collections to find the right collection (and which organisations will see it). Create one with create-collection if none fits.
3. Check for an existing guide on the topic with search-guides to avoid duplicates; update it with update-guide if it exists.
4. Create the guide with create-guide. Leave status as "draft" unless the user asked you to publish.

Images: upload screenshots and GIFs with upload-image (from a public URL or base64) and paste the Markdown it returns into the guide. list-images shows what's already uploaded. Admins can also upload by hand under Admin → Media.

Every change is saved as a revision the admin can restore from the web backend.
TXT)]
class AdminServer extends Server
{
    // List every tool in one response; some AI apps don't request further pages.
    public int $defaultPaginationLength = 50;

    protected function boot(): void
    {
        $this->name = config('brand.mcp_name').' (Admin)';
    }

    protected array $tools = [
        GetAuthoringGuide::class,
        ListOrganisations::class,
        GetOrganisation::class,
        CreateOrganisation::class,
        UpdateOrganisation::class,
        AddContact::class,
        RemoveContact::class,
        ListCollections::class,
        CreateCollection::class,
        UpdateCollection::class,
        DeleteCollection::class,
        ListGuides::class,
        SearchGuides::class,
        GetGuide::class,
        CreateGuide::class,
        UpdateGuide::class,
        DeleteGuide::class,
        UploadImage::class,
        ListImages::class,
    ];
}
