<?php

namespace App\Mcp\Tools\Admin;

use App\Models\Collection;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Create a collection (sidebar section) and choose which organisations can see it.')]
class CreateCollection extends AdminTool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon' => ['nullable', 'string', 'max:50'],
            'organisation_ids' => ['nullable', 'array'],
            'organisation_ids.*' => ['integer', 'exists:organisations,id'],
        ]);

        $collection = Collection::create([
            ...collect($data)->except('organisation_ids')->all(),
            'position' => (int) Collection::max('position') + 1,
        ]);
        $collection->organisations()->sync($data['organisation_ids'] ?? []);

        return Response::structured(['created' => $this->collectionSummary($collection)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('Section name shown in the sidebar, e.g. "Email".')->required(),
            'description' => $schema->string()->description('Short description shown on the knowledge base home page.'),
            'icon' => $schema->string()->description('Optional Lucide icon name, e.g. "mail", "globe", "shield".'),
            'organisation_ids' => $schema->array()->items($schema->integer())->description('Organisations that can see this collection. Use list-organisations for ids.'),
        ];
    }
}
