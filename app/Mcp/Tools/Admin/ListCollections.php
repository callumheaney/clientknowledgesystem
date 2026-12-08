<?php

namespace App\Mcp\Tools\Admin;

use App\Models\Collection;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List collections (sidebar sections), with the organisations that can see each one. Optionally filter to one organisation.')]
class ListCollections extends AdminTool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $request->validate(['organisation_id' => ['nullable', 'integer']]);

        $collections = Collection::query()
            ->when($data['organisation_id'] ?? null, fn ($q, $id) => $q->whereHas('organisations', fn ($q) => $q->whereKey($id)))
            ->orderBy('position')
            ->orderBy('title')
            ->get()
            ->map(fn (Collection $c) => $this->collectionSummary($c));

        if ($collections->isEmpty()) {
            return Response::text('No collections found. Create one with create-collection.');
        }

        return Response::structured(['collections' => $collections->all()]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'organisation_id' => $schema->integer()->description('Only collections shared with this organisation.'),
        ];
    }
}
