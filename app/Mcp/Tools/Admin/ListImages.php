<?php

namespace App\Mcp\Tools\Admin;

use App\Models\Media;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List uploaded guide images (newest first) with their URLs and Markdown tags. Optionally filter by file name or alt text.')]
class ListImages extends AdminTool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $request->validate([
            'query' => ['nullable', 'string', 'max:200'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $images = Media::query()
            ->when($data['query'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q
                ->where('filename', 'like', "%{$term}%")
                ->orWhere('alt', 'like', "%{$term}%")))
            ->latest('id')
            ->limit($data['limit'] ?? 50)
            ->get(['id', 'uuid', 'filename', 'alt', 'mime_type', 'size', 'width', 'height', 'created_at'])
            ->map(fn (Media $m) => [
                ...$m->only(['id', 'filename', 'alt', 'mime_type', 'size', 'width', 'height', 'url', 'markdown']),
                'created_at' => $m->created_at?->toIso8601String(),
            ]);

        return Response::structured(['images' => $images->values()->all()]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Only images whose file name or alt text contains this.'),
            'limit' => $schema->integer()->description('Maximum images to return (default 50).'),
        ];
    }
}
