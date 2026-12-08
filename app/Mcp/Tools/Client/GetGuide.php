<?php

namespace App\Mcp\Tools\Client;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Read a guide in full (Markdown). Pass the guide id, its URL, or its "collection/guide" path.')]
class GetGuide extends ClientTool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['guide' => ['required']]);

        $guide = $this->kb($request)->locate((string) $data['guide']);

        if (! $guide) {
            return Response::error('Guide not found. Use search-guides or list-guides to find a valid id.');
        }

        $header = "# {$guide->title}\n\n"
            .($guide->description ? "> {$guide->description}\n\n" : '')
            ."Collection: {$guide->collection->title}  \n"
            ."URL: {$guide->portalUrl()}  \n"
            .'Last updated: '.$guide->updated_at->toDayDateTimeString()."\n\n---\n\n";

        return Response::text($header.$guide->content);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'guide' => $schema->string()->description('Guide id (e.g. "12"), full URL, or "collection-slug/guide-slug".')->required(),
        ];
    }
}
