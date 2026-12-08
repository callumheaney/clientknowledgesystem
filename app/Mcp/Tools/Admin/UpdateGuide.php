<?php

namespace App\Mcp\Tools\Admin;

use App\Models\Guide;
use App\Services\GuideWriter;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Update a guide. Only the fields you pass change; content replaces the whole body, so fetch it with get-guide first. Set status to publish or unpublish.')]
class UpdateGuide extends AdminTool
{
    public function handle(Request $request, GuideWriter $writer): Response|ResponseFactory
    {
        $data = $request->validate([
            'id' => ['required', 'integer'],
            'collection_id' => ['sometimes', 'integer', 'exists:collections,id'],
            'title' => ['sometimes', 'string', 'max:255'],
            'content' => ['sometimes', 'string', 'max:1000000'],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:guides,id'],
            'status' => ['sometimes', 'in:draft,published'],
            'slug' => ['sometimes', 'alpha_dash', 'max:255'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:50'],
            'position' => ['sometimes', 'integer', 'min:0'],
        ]);

        $guide = Guide::find($data['id']);

        if (! $guide) {
            return Response::error('Guide not found.');
        }

        $guide = $writer->update($guide, collect($data)->except('id')->all(), $request->user(), 'mcp');

        return Response::structured(['updated' => $this->guideSummary($guide)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Guide id.')->required(),
            'collection_id' => $schema->integer()->description('Move to another collection.'),
            'title' => $schema->string(),
            'content' => $schema->string()->description('Full replacement Markdown body.'),
            'description' => $schema->string(),
            'parent_id' => $schema->integer()->description('New parent guide id, or null for top level.'),
            'status' => $schema->string()->enum(['draft', 'published']),
            'slug' => $schema->string(),
            'icon' => $schema->string(),
            'position' => $schema->integer(),
        ];
    }
}
