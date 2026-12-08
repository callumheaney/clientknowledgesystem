<?php

namespace App\Http\Controllers\Portal;

use App\Models\GuideFeedback;
use App\Services\KnowledgeBase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GuideController extends PortalController
{
    public function show(Request $request, string $collection, string $guide): Response
    {
        $organisation = $this->organisation($request);
        abort_unless($organisation, 404);

        $kb = KnowledgeBase::for($organisation);
        $model = $kb->find($collection, $guide);
        abort_unless($model, 404);

        $order = $kb->readingOrder();
        $index = collect($order)->search(fn ($g) => $g['id'] === $model->id);

        $children = $kb->guides()
            ->where('parent_id', $model->id)
            ->orderBy('position')
            ->get(['id', 'collection_id', 'title', 'slug', 'description'])
            ->map(fn ($c) => [
                'title' => $c->title,
                'description' => $c->description,
                'url' => route('docs.show', [$model->collection->slug, $c->slug], false),
            ]);

        $breadcrumbs = [];
        $cursor = $model->parent;
        while ($cursor) {
            array_unshift($breadcrumbs, [
                'title' => $cursor->title,
                'url' => route('docs.show', [$model->collection->slug, $cursor->slug], false),
            ]);
            $cursor = $cursor->parent;
        }

        $feedback = GuideFeedback::where('guide_id', $model->id)->where('user_id', $request->user()->id)->first();

        return Inertia::render('portal/guide', [
            ...$this->shell($request, $organisation, $kb),
            'guide' => [
                'id' => $model->id,
                'title' => $model->title,
                'description' => $model->description,
                'icon' => $model->icon,
                'html' => $model->content_html,
                'toc' => $model->toc ?? [],
                'url' => route('docs.show', [$model->collection->slug, $model->slug], false),
                'collection' => ['title' => $model->collection->title, 'slug' => $model->collection->slug],
                'breadcrumbs' => $breadcrumbs,
                'children' => $children,
                'updated_at' => $model->updated_at->toIso8601String(),
                'feedback' => $feedback?->helpful,
            ],
            'previous' => $index !== false && $index > 0 ? $order[$index - 1] : null,
            'next' => $index !== false && isset($order[$index + 1]) ? $order[$index + 1] : null,
        ]);
    }

    public function feedback(Request $request, string $collection, string $guide): RedirectResponse
    {
        $organisation = $this->organisation($request);
        abort_unless($organisation, 404);

        $model = KnowledgeBase::for($organisation)->find($collection, $guide);
        abort_unless($model, 404);

        $data = $request->validate([
            'helpful' => ['required', 'boolean'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        GuideFeedback::updateOrCreate(
            ['guide_id' => $model->id, 'user_id' => $request->user()->id],
            $data,
        );

        return back()->with('success', 'Thanks for the feedback!');
    }
}
