<?php

namespace App\Services;

use App\Models\Guide;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates and updates guides, keeping a revision of every change.
 * Shared by the admin screens and the admin MCP server.
 */
class GuideWriter
{
    public const FIELDS = ['collection_id', 'parent_id', 'title', 'slug', 'description', 'icon', 'content', 'status', 'position'];

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, ?User $user, string $source = 'web'): Guide
    {
        return DB::transaction(function () use ($attributes, $user, $source) {
            $guide = new Guide(Arr::only($attributes, self::FIELDS));
            $guide->status ??= Guide::STATUS_DRAFT;
            $guide->position ??= (int) Guide::where('collection_id', $guide->collection_id)
                ->where('parent_id', $guide->parent_id)
                ->max('position') + 1;
            $guide->created_by = $user?->id;
            $guide->updated_by = $user?->id;

            $this->guardParent($guide);
            $this->guardSlug($guide);
            $guide->save();

            $this->revision($guide, $user, $source);

            return $guide->fresh(['collection']);
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Guide $guide, array $attributes, ?User $user, string $source = 'web'): Guide
    {
        return DB::transaction(function () use ($guide, $attributes, $user, $source) {
            $guide->fill(Arr::only($attributes, self::FIELDS));

            if (! $guide->isDirty()) {
                return $guide;
            }

            // Moving collections: children stay with their own collection, so detach the parent.
            if ($guide->isDirty('collection_id') && ! array_key_exists('parent_id', $attributes)) {
                $guide->parent_id = null;
            }

            if ($guide->isDirty('status') && $guide->status === Guide::STATUS_DRAFT) {
                $guide->published_at = null;
            }

            $contentChanged = $guide->isDirty(['title', 'description', 'content']);
            $guide->updated_by = $user?->id;

            $this->guardParent($guide);
            $this->guardSlug($guide);
            $guide->save();

            if ($contentChanged) {
                $this->revision($guide, $user, $source);
            }

            return $guide->fresh(['collection']);
        });
    }

    public function restoreRevision(Guide $guide, int $revisionId, ?User $user): Guide
    {
        $revision = $guide->revisions()->findOrFail($revisionId);

        return $this->update($guide, [
            'title' => $revision->title,
            'description' => $revision->description,
            'content' => $revision->content,
        ], $user, 'restore');
    }

    private function revision(Guide $guide, ?User $user, string $source): void
    {
        $guide->revisions()->create([
            'user_id' => $user?->id,
            'title' => $guide->title,
            'description' => $guide->description,
            'content' => $guide->content,
            'source' => $source,
        ]);
    }

    private function guardParent(Guide $guide): void
    {
        if ($guide->parent_id === null) {
            return;
        }

        $parent = Guide::find($guide->parent_id);

        if (! $parent || $parent->collection_id !== (int) $guide->collection_id) {
            throw ValidationException::withMessages(['parent_id' => 'The parent guide must be in the same collection.']);
        }

        // Prevent cycles.
        $cursor = $parent;
        while ($cursor) {
            if ($guide->exists && $cursor->id === $guide->id) {
                throw ValidationException::withMessages(['parent_id' => 'A guide cannot be nested inside itself.']);
            }
            $cursor = $cursor->parent;
        }
    }

    private function guardSlug(Guide $guide): void
    {
        if (blank($guide->slug)) {
            return;
        }

        $taken = Guide::withTrashed()
            ->where('collection_id', $guide->collection_id)
            ->where('slug', $guide->slug)
            ->when($guide->exists, fn ($q) => $q->whereKeyNot($guide->id))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages(['slug' => 'Another guide in this collection already uses that slug.']);
        }
    }
}
