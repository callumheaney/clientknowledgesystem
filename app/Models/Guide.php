<?php

namespace App\Models;

use App\Support\Markdown\MarkdownRenderer;
use Database\Factories\GuideFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Guide extends Model
{
    /** @use HasFactory<GuideFactory> */
    use HasFactory, SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    protected $fillable = [
        'collection_id',
        'parent_id',
        'title',
        'slug',
        'description',
        'icon',
        'content',
        'status',
        'position',
        'created_by',
        'updated_by',
    ];

    protected $attributes = [
        'status' => self::STATUS_DRAFT,
        'position' => 0,
    ];

    protected $hidden = [
        'content_html',
    ];

    protected function casts(): array
    {
        return [
            'toc' => 'array',
            'published_at' => 'datetime',
            'position' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Guide $guide) {
            if (blank($guide->slug)) {
                $guide->slug = static::uniqueSlug($guide->collection_id, $guide->title, $guide->id);
            }

            if ($guide->isDirty('content') || $guide->content_html === null) {
                $rendered = app(MarkdownRenderer::class)->render((string) $guide->content);
                $guide->content_html = $rendered['html'];
                $guide->toc = $rendered['toc'];
            }

            if ($guide->status === self::STATUS_PUBLISHED && $guide->published_at === null) {
                $guide->published_at = now();
            }
        });
    }

    public static function uniqueSlug(int $collectionId, string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'guide';
        $slug = $base;
        $i = 2;

        while (static::withTrashed()
            ->where('collection_id', $collectionId)
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    /**
     * @return BelongsTo<Collection, $this>
     */
    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class);
    }

    /**
     * @return BelongsTo<Guide, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Guide::class, 'parent_id');
    }

    /**
     * @return HasMany<Guide, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Guide::class, 'parent_id')->orderBy('position')->orderBy('title');
    }

    /**
     * @return HasMany<GuideRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(GuideRevision::class)->latest('id');
    }

    /**
     * @return HasMany<GuideFeedback, $this>
     */
    public function feedback(): HasMany
    {
        return $this->hasMany(GuideFeedback::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @param  Builder<Guide>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', self::STATUS_PUBLISHED);
    }

    /**
     * Published guides in collections shared with the organisation.
     *
     * @param  Builder<Guide>  $query
     */
    public function scopeVisibleTo(Builder $query, Organisation $organisation): void
    {
        $query->published()->whereHas(
            'collection.organisations',
            fn (Builder $q) => $q->whereKey($organisation->getKey()),
        );
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function isVisibleTo(Organisation $organisation): bool
    {
        return $this->isPublished()
            && $this->collection->organisations()->whereKey($organisation->getKey())->exists();
    }

    public function portalUrl(): string
    {
        return route('docs.show', [$this->collection->slug, $this->slug]);
    }

    /**
     * Plain-text excerpt of the content, for search results.
     */
    public function excerpt(int $limit = 180, ?string $around = null): string
    {
        $html = preg_replace([
            '/<a[^>]*class="heading-anchor"[^>]*>.*?<\/a>/s',
            '/<span class="kb-step-number">.*?<\/span>/s',
            '/<div class="kb-code-header">.*?<\/div>/s',
            '/<div class="kb-tab-list".*?<\/div>/s',
        ], ' ', (string) $this->content_html);
        $text = html_entity_decode(strip_tags(preg_replace('/<[^>]+>/', ' $0 ', $html)), ENT_QUOTES | ENT_HTML5);
        $text = trim(preg_replace(['/\s+/', '/\s+([.,;:!?)])/'], [' ', '$1'], $text));

        if ($around !== null && ($pos = mb_stripos($text, $around)) !== false && $pos > 60) {
            $text = '…'.mb_substr($text, $pos - 60);
        }

        return Str::limit($text, $limit);
    }
}
