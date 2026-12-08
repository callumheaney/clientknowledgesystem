<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\Organisation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OrganisationController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/organisations/index', [
            'organisations' => Organisation::withCount(['users', 'collections'])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/organisations/form', [
            'organisation' => null,
            'collections' => Collection::orderBy('position')->get(['id', 'title']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $organisation = Organisation::create($data);
        $organisation->collections()->sync($data['collection_ids'] ?? []);

        return to_route('admin.organisations.edit', $organisation)->with('success', 'Organisation created. Add contacts below so they can log in.');
    }

    public function edit(Organisation $organisation): Response
    {
        return Inertia::render('admin/organisations/form', [
            'organisation' => [
                ...$organisation->only(['id', 'name', 'slug', 'logo_url', 'accent_color', 'welcome_message', 'mcp_allowed']),
                'collection_ids' => $organisation->collections()->pluck('collections.id'),
            ],
            'contacts' => $organisation->users()->orderBy('name')->get(['id', 'name', 'email', 'mcp_enabled', 'last_login_at']),
            'collections' => Collection::orderBy('position')->get(['id', 'title']),
        ]);
    }

    public function update(Request $request, Organisation $organisation): RedirectResponse
    {
        $data = $this->validated($request, $organisation);
        $organisation->update($data);
        $organisation->collections()->sync($data['collection_ids'] ?? []);

        return back()->with('success', 'Organisation saved.');
    }

    public function destroy(Organisation $organisation): RedirectResponse
    {
        $organisation->users()->each(fn ($user) => $user->delete());
        $organisation->delete();

        return to_route('admin.organisations.index')->with('success', 'Organisation and its contacts deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Organisation $organisation = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'alpha_dash', 'max:255', Rule::unique('organisations')->ignore($organisation)],
            'logo_url' => ['nullable', 'url', 'max:2048'],
            'accent_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'welcome_message' => ['nullable', 'string', 'max:2000'],
            'mcp_allowed' => ['boolean'],
            'collection_ids' => ['array'],
            'collection_ids.*' => ['integer', 'exists:collections,id'],
        ]);

        return $data;
    }
}
