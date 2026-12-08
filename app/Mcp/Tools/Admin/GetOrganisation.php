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
#[Description('Get an organisation with its contacts and the collections it can see.')]
class GetOrganisation extends AdminTool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $request->validate(['id' => ['required', 'integer']]);
        $organisation = Organisation::find($request->get('id'));

        return $organisation
            ? Response::structured($this->organisationSummary($organisation))
            : Response::error('Organisation not found. Use list-organisations for ids.');
    }

    public function schema(JsonSchema $schema): array
    {
        return ['id' => $schema->integer()->description('Organisation id.')->required()];
    }
}
