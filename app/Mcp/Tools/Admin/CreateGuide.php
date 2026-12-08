<?php

namespace App\Mcp\Tools\Admin;

use App\Services\GuideWriter;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Create a guide in a collection. Content is Markdown (see get-authoring-guide). New guides are drafts unless status is "published".')]
class CreateGuide extends AdminTool
{
    public function handle(Request $request, GuideWriter $writer): Response|ResponseFactory
    {
        $data = $request->validate([
            'collection_id' => ['required', 'integer', 'exists:collections,id'],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:1000000'],
            'description' => ['nullable', 'string', 'max:500'],
            'parent_id' => ['nullable', 'integer', 'exists:guides,id'],
            'status' => ['nullable', 'in:draft,published'],
            'slug' => ['nullable', 'alpha_dash', 'max:255'],
            'icon' => ['nullable', 'string', 'max:50'],
            'position' => ['nullable', 'integer', 'min:0'],
        ]);

        $guide = $writer->create($data, $request->user(), 'mcp');

        return Response::structured(['created' => $this->guideSummary($guide)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'collection_id' => $schema->integer()->description('Collection to add the guide to (see list-collections).')->required(),
            'title' => $schema->string()->description('Guide title, e.g. "Set up your email on iPhone".')->required(),
            'content' => $schema->string()->description('Guide body in Markdown. Do not repeat the title as a # heading.')->required(),
            'description' => $schema->string()->description('One-line summary shown under the title and in search results.'),
            'parent_id' => $schema->integer()->description('Nest under this guide (must be in the same collection).'),
            'status' => $schema->string()->enum(['draft', 'published'])->description('Defaults to draft.'),
            'slug' => $schema->string()->description('URL slug. Generated from the title if omitted.'),
            'icon' => $schema->string()->description('Optional Lucide icon name.'),
            'position' => $schema->integer()->description('Sort order among siblings. Defaults to last.'),
        ];
    }
}
