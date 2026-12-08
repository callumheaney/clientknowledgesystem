<?php

namespace App\Mcp\Tools\Admin;

use App\Models\Guide;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Search all guides (drafts included) by keyword in the title, description or content.')]
class SearchGuides extends AdminTool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $request->validate(['query' => ['required', 'string', 'min:2', 'max:200']]);
        $terms = collect(preg_split('/\s+/', trim($data['query'])))->filter(fn ($t) => mb_strlen($t) > 1)->take(6);

        $guides = Guide::with('collection:id,title,slug')
            ->where(function ($q) use ($terms) {
                foreach ($terms as $term) {
                    $like = '%'.addcslashes($term, '%_\\').'%';
                    $q->orWhere('title', 'like', $like)->orWhere('description', 'like', $like)->orWhere('content', 'like', $like);
                }
            })
            ->limit(25)
            ->get()
            ->sortByDesc(fn (Guide $g) => $terms->sum(fn ($t) => (str_contains(mb_strtolower($g->title), mb_strtolower($t)) ? 10 : 0)
                + min(substr_count(mb_strtolower((string) $g->content), mb_strtolower($t)), 5)))
            ->map(fn (Guide $g) => [...$this->guideSummary($g), 'excerpt' => $g->excerpt(160, $terms->first())])
            ->values();

        if ($guides->isEmpty()) {
            return Response::text('No guides matched.');
        }

        return Response::structured(['results' => $guides->all()]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Keywords to search for.')->required(),
        ];
    }
}
