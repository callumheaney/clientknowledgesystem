<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\Guide;
use App\Models\Organisation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CollectionController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/collections/index', [
            'collections' => Collection::with('organisations:id,name')
                ->withCount(['guides', 'guides as published_count' => fn ($q) => $q->where('status', Guide::STATUS_PUBLISHED)])
                ->orderBy('position')
                ->orderBy('title')
                ->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/collections/form', [
            'collection' => null,
            'organisations' => Organisation::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['position'] ??= (int) Collection::max('position') + 1;

        $collection = Collection::create($data);
        $collection->organisations()->sync($data['organisation_ids'] ?? []);

        return to_route('admin.collections.edit', $collection)->with('success', 'Collection created.');
    }

    public function edit(Collection $collection): Response
    {
        return Inertia::render('admin/collections/form', [
            'collection' => [
                ...$collection->only(['id', 'title', 'slug', 'description', 'icon', 'position']),
                'organisation_ids' => $collection->organisations()->pluck('organisations.id'),
            ],
            'guides' => $collection->guides()->get(['id', 'parent_id', 'title', 'slug', 'status', 'position', 'updated_at']),
            'organisations' => Organisation::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Collection $collection): RedirectResponse
    {
        $data = $this->validated($request, $collection);
        $collection->update($data);
        $collection->organisations()->sync($data['organisation_ids'] ?? []);

        return back()->with('success', 'Collection saved.');
    }

    public function destroy(Collection $collection): RedirectResponse
    {
        $collection->delete();

        return to_route('admin.collections.index')->with('success', 'Collection and its guides deleted.');
    }

    public function move(Request $request, Collection $collection): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]])['direction'];

        $ordered = Collection::orderBy('position')->orderBy('title')->get()->values();
        $index = $ordered->search(fn ($c) => $c->is($collection));
        $swap = $direction === 'up' ? $index - 1 : $index + 1;

        if ($index !== false && isset($ordered[$swap])) {
            $items = $ordered->all();
            [$items[$index], $items[$swap]] = [$items[$swap], $items[$index]];
            foreach ($items as $position => $item) {
                $item->updateQuietly(['position' => $position]);
            }
        }

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Collection $collection = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'alpha_dash', 'max:255', Rule::unique('collections')->ignore($collection)],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon' => ['nullable', 'string', 'max:50'],
            'position' => ['nullable', 'integer', 'min:0'],
            'organisation_ids' => ['array'],
            'organisation_ids.*' => ['integer', 'exists:organisations,id'],
        ]);
    }
}
