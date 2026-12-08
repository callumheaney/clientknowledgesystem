<?php

namespace App\Models;

use Database\Factories\CollectionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A collection is a group of guides (a sidebar section). It can be shared
 * with one or more organisations; only those organisations can see it.
 */
class Collection extends Model
{
    /** @use HasFactory<CollectionFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'description',
        'icon',
        'position',
    ];

    protected static function booted(): void
    {
        static::saving(function (Collection $collection) {
            if (blank($collection->slug)) {
                $collection->slug = static::uniqueSlug($collection->title, $collection->id);
            }
        });
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'collection';
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    /**
     * @return HasMany<Guide, $this>
     */
    public function guides(): HasMany
    {
        return $this->hasMany(Guide::class)->orderBy('position')->orderBy('title');
    }

    /**
     * @return BelongsToMany<Organisation, $this>
     */
    public function organisations(): BelongsToMany
    {
        return $this->belongsToMany(Organisation::class)->orderBy('name');
    }
}
