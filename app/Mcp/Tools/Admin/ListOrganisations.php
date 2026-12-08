<?php

namespace App\Mcp\Tools\Admin;

use App\Models\Organisation;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List client organisations and the collections each one can see.')]
class ListOrganisations extends AdminTool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $organisations = Organisation::with('collections:id,title')
            ->withCount('users')
            ->orderBy('name')
            ->get()
            ->map(fn (Organisation $o) => [
                'id' => $o->id,
                'name' => $o->name,
                'slug' => $o->slug,
                'contacts' => $o->users_count,
                'collections' => $o->collections->map(fn ($c) => ['id' => $c->id, 'title' => $c->title])->values()->all(),
            ]);

        if ($organisations->isEmpty()) {
            return Response::text('There are no organisations yet. Add them in the admin backend.');
        }

        return Response::structured(['organisations' => $organisations->all()]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
