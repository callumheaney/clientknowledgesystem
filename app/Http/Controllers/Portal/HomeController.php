<?php

namespace App\Http\Controllers\Portal;

use App\Services\KnowledgeBase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends PortalController
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $organisation = $this->organisation($request);

        if (! $organisation) {
            return $request->user()->isAdmin()
                ? to_route('admin.organisations.index')
                : Inertia::render('portal/no-access');
        }

        $kb = KnowledgeBase::for($organisation);

        $recent = $kb->guides()
            ->with('collection:id,title,slug')
            ->latest('updated_at')
            ->limit(6)
            ->get()
            ->map(fn ($g) => [
                'id' => $g->id,
                'title' => $g->title,
                'description' => $g->description,
                'collection' => $g->collection->title,
                'url' => $g->portalUrl(),
                'updated_at' => $g->updated_at->toIso8601String(),
            ]);

        return Inertia::render('portal/home', [
            ...$this->shell($request, $organisation, $kb),
            'welcome' => $organisation->welcome_message,
            'recent' => $recent,
        ]);
    }
}
