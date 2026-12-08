<?php

namespace App\Mcp\Tools\Admin;

use App\Models\Guide;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive]
#[Description('Delete a guide. Its child guides move up a level. Only do this when the user explicitly asks; prefer setting status to draft to hide a guide.')]
class DeleteGuide extends AdminTool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['id' => ['required', 'integer']]);
        $guide = Guide::find($data['id']);

        if (! $guide) {
            return Response::error('Guide not found.');
        }

        $guide->children()->update(['parent_id' => $guide->parent_id]);
        $guide->delete();

        return Response::text("Deleted \"{$guide->title}\" (id {$guide->id}). It can be recovered from the database if needed.");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Guide id.')->required(),
        ];
    }
}
