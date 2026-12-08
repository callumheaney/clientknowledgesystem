<?php

namespace App\Models;

use Database\Factories\OrganisationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Organisation extends Model
{
    /** @use HasFactory<OrganisationFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'logo_url',
        'accent_color',
        'welcome_message',
        'mcp_allowed',
    ];

    protected $attributes = [
        'mcp_allowed' => true,
    ];

    protected function casts(): array
    {
        return [
            'mcp_allowed' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Organisation $organisation) {
            if (blank($organisation->slug)) {
                $organisation->slug = static::uniqueSlug($organisation->name, $organisation->id);
            }
        });
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'organisation';
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return BelongsToMany<Collection, $this>
     */
    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class)->orderBy('position')->orderBy('title');
    }
}
