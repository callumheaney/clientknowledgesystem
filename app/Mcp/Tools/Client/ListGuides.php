<?php

namespace App\Mcp\Tools\Client;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List every guide in the knowledge base, grouped by collection, as an outline with ids and URLs.')]
class ListGuides extends ClientTool
{
    public function handle(Request $request): Response
    {
        $kb = $this->kb($request);
        $navigation = $kb->navigation();

        if ($navigation === []) {
            return Response::text('The knowledge base for '.$kb->organisation()->name.' has no published guides yet.');
        }

        $lines = ['# '.$kb->organisation()->name.' knowledge base', ''];

        $walk = function (array $nodes, int $depth) use (&$walk, &$lines) {
            foreach ($nodes as $node) {
                $lines[] = str_repeat('  ', $depth).'- '.$node['title'].' (id: '.$node['id'].', '.url($node['url']).')';
                $walk($node['children'], $depth + 1);
            }
        };

        foreach ($navigation as $collection) {
            $lines[] = '## '.$collection['title'];
            if ($collection['description']) {
                $lines[] = $collection['description'];
            }
            $walk($collection['guides'], 0);
            $lines[] = '';
        }

        return Response::text(implode("\n", $lines));
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
