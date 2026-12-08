<?php

namespace App\Mcp\Tools\Admin;

use App\Models\Collection;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive]
#[Description('Delete a collection. Refuses if it still contains guides unless delete_guides is true, which deletes them too. Only do this when the user explicitly asks; to hide a collection from someone, update the organisations it is shared with instead.')]
class DeleteCollection extends AdminTool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'id' => ['required', 'integer'],
            'delete_guides' => ['nullable', 'boolean'],
        ]);

        $collection = Collection::withCount('guides')->find($data['id']);

        if (! $collection) {
            return Response::error('Collection not found.');
        }

        if ($collection->guides_count > 0 && ! ($data['delete_guides'] ?? false)) {
            return Response::error("\"{$collection->title}\" still has {$collection->guides_count} guide(s). Move them with update-guide, or call again with delete_guides: true to delete them as well (confirm with the user first).");
        }

        $collection->guides()->get()->each->delete();
        $collection->delete();

        return Response::text("Deleted the \"{$collection->title}\" collection".($collection->guides_count ? " and its {$collection->guides_count} guide(s)." : '.'));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Collection id.')->required(),
            'delete_guides' => $schema->boolean()->description('Also delete the guides in it. Defaults to false.'),
        ];
    }
}
