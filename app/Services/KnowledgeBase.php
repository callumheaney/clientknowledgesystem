<?php

namespace App\Services;

use App\Models\Collection;
use App\Models\Guide;
use App\Models\Organisation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection as SupportCollection;

/**
 * Read access to the knowledge base, always scoped to one organisation.
 * Used by the client portal and the client MCP server so both see exactly the same guides.
 */
class KnowledgeBase
{
    public function __construct(private Organisation $organisation) {}

    public static function for(Organisation $organisation): self
    {
        return new self($organisation);
    }

    public function organisation(): Organisation
    {
        return $this->organisation;
    }

    /**
     * @return Builder<Guide>
     */
    public function guides(): Builder
    {
        return Guide::query()->visibleTo($this->organisation);
    }

    /**
     * Collections shared with the organisation, each with its published guide tree.
     *
     * @return list<array<string, mixed>>
     */
    public function navigation(): array
    {
        $collections = $this->organisation->collections()->get();

        $guides = $this->guides()
            ->whereIn('collection_id', $collections->modelKeys())
            ->orderBy('position')
            ->orderBy('title')
            ->get(['id', 'collection_id', 'parent_id', 'title', 'slug', 'icon', 'position', 'description']);

        return $collections
            ->map(fn (Collection $collection) => [
                'id' => $collection->id,
                'title' => $collection->title,
                'slug' => $collection->slug,
                'description' => $collection->description,
                'icon' => $collection->icon,
                'guides' => $this->tree($guides->where('collection_id', $collection->id), null, $collection->slug),
            ])
            ->filter(fn ($c) => $c['guides'] !== [])
            ->values()
            ->all();
    }

    /**
     * Flattened reading order (for previous / next links).
     *
     * @return list<array<string, mixed>>
     */
    public function readingOrder(): array
    {
        $flat = [];

        $walk = function (array $nodes, array $collection) use (&$walk, &$flat) {
            foreach ($nodes as $node) {
                $flat[] = ['id' => $node['id'], 'title' => $node['title'], 'url' => $node['url'], 'collection' => $collection['title']];
                $walk($node['children'], $collection);
            }
        };

        foreach ($this->navigation() as $collection) {
            $walk($collection['guides'], $collection);
        }

        return $flat;
    }

    public function find(string $collectionSlug, string $guideSlug): ?Guide
    {
        return $this->guides()
            ->whereHas('collection', fn ($q) => $q->where('slug', $collectionSlug))
            ->where('slug', $guideSlug)
            ->with('collection')
            ->first();
    }

    /**
     * Find a guide by id, "collection/guide" path, or portal URL.
     */
    public function locate(string|int $reference): ?Guide
    {
        if (is_int($reference) || ctype_digit($reference)) {
            return $this->guides()->with('collection')->find((int) $reference);
        }

        $path = parse_url($reference, PHP_URL_PATH) ?: $reference;
        $parts = array_values(array_filter(explode('/', trim($path, '/'))));

        if (($parts[0] ?? null) === 'docs') {
            array_shift($parts);
        }

        if (count($parts) >= 2) {
            return $this->find($parts[0], $parts[1]);
        }

        return $this->guides()->with('collection')->where('slug', $parts[0] ?? '')->first();
    }

    /**
     * Simple relevance search across titles, descriptions and content.
     *
     * @return SupportCollection<int, array<string, mixed>>
     */
    public function search(string $query, int $limit = 10): SupportCollection
    {
        $query = trim($query);

        if (mb_strlen($query) < 2) {
            return collect();
        }

        $terms = collect(preg_split('/\s+/', mb_strtolower($query)))->filter(fn ($t) => mb_strlen($t) > 1)->take(6);

        $guides = $this->guides()
            ->with('collection:id,title,slug')
            ->where(function (Builder $q) use ($terms) {
                foreach ($terms as $term) {
                    $like = '%'.addcslashes($term, '%_\\').'%';
                    $q->orWhere('title', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhere('content', 'like', $like);
                }
            })
            ->limit(100)
            ->get();

        return $guides
            ->map(function (Guide $guide) use ($terms, $query) {
                $title = mb_strtolower($guide->title);
                $description = mb_strtolower((string) $guide->description);
                $content = mb_strtolower((string) $guide->content);
                $score = str_contains($title, mb_strtolower($query)) ? 50 : 0;

                foreach ($terms as $term) {
                    $score += str_contains($title, $term) ? 10 : 0;
                    $score += str_contains($description, $term) ? 4 : 0;
                    $score += min(substr_count($content, $term), 5);
                }

                return [
                    'id' => $guide->id,
                    'title' => $guide->title,
                    'description' => $guide->description,
                    'collection' => $guide->collection->title,
                    'excerpt' => $guide->excerpt(160, $terms->first()),
                    'url' => $guide->portalUrl(),
                    'score' => $score,
                ];
            })
            ->sortByDesc('score')
            ->take($limit)
            ->values();
    }

    /**
     * @param  SupportCollection<int, Guide>  $guides
     * @return list<array<string, mixed>>
     */
    private function tree(SupportCollection $guides, ?int $parentId, string $collectionSlug): array
    {
        $ids = $guides->pluck('id')->all();

        return $guides
            ->filter(fn (Guide $g) => $parentId === null
                ? ($g->parent_id === null || ! in_array($g->parent_id, $ids, true))
                : $g->parent_id === $parentId)
            ->map(fn (Guide $g) => [
                'id' => $g->id,
                'title' => $g->title,
                'slug' => $g->slug,
                'icon' => $g->icon,
                'url' => route('docs.show', [$collectionSlug, $g->slug], false),
                'children' => $this->tree($guides, $g->id, $collectionSlug),
            ])
            ->values()
            ->all();
    }
}
