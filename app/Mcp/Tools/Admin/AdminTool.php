<?php

namespace App\Mcp\Tools\Admin;

use App\Models\Collection;
use App\Models\Guide;
use App\Models\Organisation;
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

    /**
     * @return array<string, mixed>
     */
    protected function organisationSummary(Organisation $organisation, bool $withContacts = true): array
    {
        $organisation->loadMissing(['collections:id,title', 'users']);

        return array_filter([
            'id' => $organisation->id,
            'name' => $organisation->name,
            'slug' => $organisation->slug,
            'accent_color' => $organisation->accent_color,
            'logo_url' => $organisation->logo_url,
            'welcome_message' => $organisation->welcome_message,
            'mcp_allowed' => $organisation->mcp_allowed,
            'collections' => $organisation->collections->map(fn ($c) => ['id' => $c->id, 'title' => $c->title])->values()->all(),
            'contacts' => $withContacts ? $organisation->users->sortBy('name')->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'mcp_enabled' => $u->mcp_enabled,
                'last_login_at' => $u->last_login_at?->toIso8601String(),
            ])->values()->all() : null,
            'admin_url' => route('admin.organisations.edit', $organisation),
        ], fn ($v) => $v !== null);
    }
}
