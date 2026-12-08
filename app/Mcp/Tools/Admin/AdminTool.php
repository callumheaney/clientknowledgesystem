<?php

namespace App\Mcp\Tools\Admin;

use App\Models\Collection;
use App\Models\Guide;
use Laravel\Mcp\Server\Tool;

abstract class AdminTool extends Tool
{
    /**
     * @return array<string, mixed>
     */
    protected function guideSummary(Guide $guide): array
    {
        return [
            'id' => $guide->id,
            'title' => $guide->title,
            'slug' => $guide->slug,
            'description' => $guide->description,
            'status' => $guide->status,
            'collection_id' => $guide->collection_id,
            'collection' => $guide->collection?->title,
            'parent_id' => $guide->parent_id,
            'position' => $guide->position,
            'updated_at' => $guide->updated_at?->toIso8601String(),
            'portal_url' => $guide->collection ? route('docs.show', [$guide->collection->slug, $guide->slug]) : null,
            'admin_url' => route('admin.guides.edit', $guide),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function collectionSummary(Collection $collection): array
    {
        $collection->loadMissing('organisations:id,name');

        return [
            'id' => $collection->id,
            'title' => $collection->title,
            'slug' => $collection->slug,
            'description' => $collection->description,
            'icon' => $collection->icon,
            'position' => $collection->position,
            'organisations' => $collection->organisations->map(fn ($o) => ['id' => $o->id, 'name' => $o->name])->values()->all(),
            'guide_count' => $collection->guides()->count(),
        ];
    }
}
