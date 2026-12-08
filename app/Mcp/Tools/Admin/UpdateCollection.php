<?php

namespace App\Mcp\Tools\Admin;

use App\Models\Collection;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Update a collection. Only the fields you pass change. organisation_ids replaces the full list of organisations that can see it.')]
class UpdateCollection extends AdminTool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $request->validate([
            'id' => ['required', 'integer'],
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:50'],
            'position' => ['sometimes', 'integer', 'min:0'],
            'organisation_ids' => ['sometimes', 'array'],
            'organisation_ids.*' => ['integer', 'exists:organisations,id'],
        ]);

        $collection = Collection::find($data['id']);

        if (! $collection) {
            return Response::error('Collection not found.');
        }

        $collection->update(collect($data)->except(['id', 'organisation_ids'])->all());

        if (array_key_exists('organisation_ids', $data)) {
            $collection->organisations()->sync($data['organisation_ids']);
        }

        return Response::structured(['updated' => $this->collectionSummary($collection->fresh())]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Collection id.')->required(),
            'title' => $schema->string(),
            'description' => $schema->string(),
            'icon' => $schema->string()->description('Lucide icon name.'),
            'position' => $schema->integer()->description('Sort order in the sidebar (lower first).'),
            'organisation_ids' => $schema->array()->items($schema->integer())->description('Replaces the organisations that can see this collection.'),
        ];
    }
}
