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
#[Description('Get a guide including its full Markdown content, ready to edit with update-guide.')]
class GetGuide extends AdminTool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $request->validate(['id' => ['required', 'integer']]);
        $guide = Guide::with('collection')->find($data['id']);

        if (! $guide) {
            return Response::error('Guide not found.');
        }

        return Response::structured([
            ...$this->guideSummary($guide),
            'icon' => $guide->icon,
            'content' => (string) $guide->content,
            'visible_to' => $guide->collection->organisations()->pluck('name')->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Guide id.')->required(),
        ];
    }
}
