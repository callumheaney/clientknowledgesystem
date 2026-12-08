<?php

namespace App\Mcp\Tools\Client;

use App\Services\KnowledgeBase;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Tool;

abstract class ClientTool extends Tool
{
    protected function kb(Request $request): KnowledgeBase
    {
        $organisation = $request->user()?->organisation;

        abort_unless($organisation, 403, 'This account is not linked to an organisation.');

        return KnowledgeBase::for($organisation);
    }
}
