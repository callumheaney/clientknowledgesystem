<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Services\KnowledgeBase;
use Illuminate\Http\Request;

abstract class PortalController extends Controller
{
    /**
     * The organisation whose knowledge base is being viewed. Clients always see their own;
     * admins can preview any organisation's view (chosen with the "Viewing as" switcher).
     */
    protected function organisation(Request $request): ?Organisation
    {
        $user = $request->user();

        if (! $user->isAdmin()) {
            return $user->organisation;
        }

        $id = $request->session()->get('portal.organisation_id');

        return ($id ? Organisation::find($id) : null)
            ?? $user->organisation
            ?? Organisation::orderBy('name')->first();
    }

    /**
     * @return array<string, mixed>
     */
    protected function shell(Request $request, Organisation $organisation, KnowledgeBase $kb): array
    {
        return [
            'organisation' => [
                'id' => $organisation->id,
                'name' => $organisation->name,
                'logo_url' => $organisation->logo_url,
                'accent_color' => $organisation->accent_color,
            ],
            'navigation' => $kb->navigation(),
            'organisations' => $request->user()->isAdmin()
                ? Organisation::orderBy('name')->get(['id', 'name'])
                : [],
        ];
    }
}
