<?php

namespace App\Mcp\Tools\Client;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Search the knowledge base guides by keywords. Returns matching guides with an excerpt; read one in full with get-guide.')]
class SearchGuides extends ClientTool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $request->validate([
            'query' => ['required', 'string', 'min:2', 'max:200'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:25'],
        ]);

        $results = $this->kb($request)->search($data['query'], $data['limit'] ?? 8)
            ->map(fn ($r) => [
                'id' => $r['id'],
                'title' => $r['title'],
                'collection' => $r['collection'],
                'description' => $r['description'],
                'excerpt' => $r['excerpt'],
                'url' => $r['url'],
            ]);

        if ($results->isEmpty()) {
            return Response::text('No guides matched "'.$data['query'].'". Try other keywords or call list-guides.');
        }

        return Response::structured(['results' => $results->values()->all()]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Keywords to search for, e.g. "add email account outlook".')->required(),
            'limit' => $schema->integer()->description('Maximum results (default 8, max 25).'),
        ];
    }
}
