<?php

namespace App\Http\Controllers\Portal;

use App\Services\KnowledgeBase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends PortalController
{
    public function __invoke(Request $request): JsonResponse
    {
        $organisation = $this->organisation($request);

        if (! $organisation) {
            return response()->json(['results' => []]);
        }

        $results = KnowledgeBase::for($organisation)->search((string) $request->query('q', ''), 12);

        return response()->json(['results' => $results->map(fn ($r) => collect($r)->except('score'))->values()]);
    }
}
