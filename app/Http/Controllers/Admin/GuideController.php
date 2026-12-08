<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\Guide;
use App\Services\GuideWriter;
use App\Support\Markdown\MarkdownRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class GuideController extends Controller
{
    public function __construct(private GuideWriter $writer) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'collection', 'status']);

        $guides = Guide::query()
            ->with(['collection:id,title,slug', 'editor:id,name', 'parent:id,title'])
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(fn ($q) => $q
                ->where('title', 'like', "%{$s}%")
                ->orWhere('content', 'like', "%{$s}%")))
            ->when($filters['collection'] ?? null, fn ($q, $c) => $q->where('collection_id', $c))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->latest('updated_at')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Guide $g) => [
                'id' => $g->id,
                'title' => $g->title,
                'slug' => $g->slug,
                'status' => $g->status,
                'collection' => $g->collection?->title,
                'parent' => $g->parent?->title,
                'editor' => $g->editor?->name,
                'updated_at' => $g->updated_at->toIso8601String(),
            ]);

        return Inertia::render('admin/guides/index', [
            'guides' => $guides,
            'filters' => $filters,
            'collections' => Collection::orderBy('position')->get(['id', 'title']),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('admin/guides/form', [
            'guide' => null,
            'defaults' => [
                'collection_id' => $request->integer('collection') ?: Collection::orderBy('position')->value('id'),
                'parent_id' => $request->integer('parent') ?: null,
            ],
            ...$this->formOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $guide = $this->writer->create($this->validated($request), $request->user());

        return to_route('admin.guides.edit', $guide)->with('success', 'Guide created.');
    }

    public function edit(Guide $guide): Response
    {
        return Inertia::render('admin/guides/form', [
            'guide' => [
                ...$guide->only(['id', 'collection_id', 'parent_id', 'title', 'slug', 'description', 'icon', 'content', 'status', 'position']),
                'published_at' => $guide->published_at?->toIso8601String(),
                'updated_at' => $guide->updated_at->toIso8601String(),
                'portal_url' => $guide->isPublished() ? route('docs.show', [$guide->collection->slug, $guide->slug]) : null,
                'organisations' => $guide->collection->organisations()->pluck('name'),
            ],
            'revisions' => $guide->revisions()->with('user:id,name')->limit(30)->get()->map(fn ($r) => [
                'id' => $r->id,
                'title' => $r->title,
                'source' => $r->source,
                'user' => $r->user?->name,
                'created_at' => $r->created_at->toIso8601String(),
            ]),
            'feedback' => [
                'helpful' => $guide->feedback()->where('helpful', true)->count(),
                'unhelpful' => $guide->feedback()->where('helpful', false)->count(),
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(Request $request, Guide $guide): RedirectResponse
    {
        $this->writer->update($guide, $this->validated($request, $guide), $request->user());

        return back()->with('success', 'Guide saved.');
    }

    public function destroy(Guide $guide): RedirectResponse
    {
        $guide->children()->update(['parent_id' => $guide->parent_id]);
        $guide->delete();

        return to_route('admin.guides.index')->with('success', 'Guide deleted.');
    }

    public function restore(Request $request, Guide $guide, int $revision): RedirectResponse
    {
        $this->writer->restoreRevision($guide, $revision, $request->user());

        return back()->with('success', 'Revision restored.');
    }

    public function preview(Request $request, MarkdownRenderer $renderer): JsonResponse
    {
        $data = $request->validate(['content' => ['nullable', 'string', 'max:1000000']]);

        return response()->json($renderer->render((string) ($data['content'] ?? '')));
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'collections' => Collection::orderBy('position')->get(['id', 'title']),
            'parents' => Guide::orderBy('title')->get(['id', 'title', 'collection_id']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Guide $guide = null): array
    {
        return $request->validate([
            'collection_id' => ['required', 'integer', 'exists:collections,id'],
            'parent_id' => ['nullable', 'integer', 'exists:guides,id', Rule::notIn(array_filter([$guide?->id]))],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'alpha_dash', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'icon' => ['nullable', 'string', 'max:50'],
            'content' => ['nullable', 'string', 'max:1000000'],
            'status' => ['required', Rule::in([Guide::STATUS_DRAFT, Guide::STATUS_PUBLISHED])],
            'position' => ['nullable', 'integer', 'min:0'],
        ]);
    }
}
