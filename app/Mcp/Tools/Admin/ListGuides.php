<?php

namespace App\Mcp\Tools\Admin;

use App\Models\Guide;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List guides (without content), optionally filtered by collection, organisation or status.')]
class ListGuides extends AdminTool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $request->validate([
            'collection_id' => ['nullable', 'integer'],
            'organisation_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:draft,published'],
        ]);

        $guides = Guide::with('collection:id,title,slug')
            ->when($data['collection_id'] ?? null, fn ($q, $id) => $q->where('collection_id', $id))
            ->when($data['organisation_id'] ?? null, fn ($q, $id) => $q->whereHas('collection.organisations', fn ($q) => $q->whereKey($id)))
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->orderBy('collection_id')
            ->orderBy('position')
            ->limit(500)
            ->get()
            ->map(fn (Guide $g) => $this->guideSummary($g));

        if ($guides->isEmpty()) {
            return Response::text('No guides found.');
        }

        return Response::structured(['guides' => $guides->all()]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'collection_id' => $schema->integer(),
            'organisation_id' => $schema->integer()->description('Only guides that organisation can see (if published).'),
            'status' => $schema->string()->enum(['draft', 'published']),
        ];
    }
}
