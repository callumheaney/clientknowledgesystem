<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * An image uploaded for use in guides. The bytes are stored base64-encoded in `data`
 * and served publicly (by unguessable uuid) from /media/{uuid}/{filename}.
 */
class Media extends Model
{
    /** Image types guides can use. SVG is left out because it can carry scripts. */
    public const MIME_TYPES = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    public const MAX_BYTES = 10 * 1024 * 1024;

    protected $fillable = ['uuid', 'filename', 'alt', 'mime_type', 'size', 'width', 'height', 'data', 'uploaded_by'];

    protected $hidden = ['data'];

    protected $appends = ['url', 'markdown'];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Store raw image bytes. Throws InvalidArgumentException when they aren't a supported image.
     */
    public static function fromBytes(string $bytes, string $filename, ?string $alt = null, ?User $uploader = null): self
    {
        if ($bytes === '') {
            throw new InvalidArgumentException('The file is empty.');
        }

        if (strlen($bytes) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Images must be 10 MB or smaller.');
        }

        $info = @getimagesizefromstring($bytes);
        $mime = $info['mime'] ?? null;

        if (! $info || ! isset(self::MIME_TYPES[$mime])) {
            throw new InvalidArgumentException('Only PNG, JPEG, GIF and WebP images can be uploaded.');
        }

        return self::create([
            'uuid' => (string) Str::uuid(),
            'filename' => self::cleanFilename($filename, self::MIME_TYPES[$mime]),
            'alt' => $alt !== null && trim($alt) !== '' ? Str::limit(trim($alt), 250, '') : null,
            'mime_type' => $mime,
            'size' => strlen($bytes),
            'width' => $info[0] ?: null,
            'height' => $info[1] ?: null,
            'data' => base64_encode($bytes),
            'uploaded_by' => $uploader?->id,
        ]);
    }

    public static function cleanFilename(string $filename, string $extension): string
    {
        $name = Str::slug(pathinfo($filename, PATHINFO_FILENAME)) ?: 'image';

        return Str::limit($name, 120, '').'.'.$extension;
    }

    public function bytes(): string
    {
        return (string) base64_decode($this->data, true);
    }

    public function getUrlAttribute(): string
    {
        return route('media.show', ['media' => $this->uuid, 'filename' => $this->filename]);
    }

    public function getMarkdownAttribute(): string
    {
        $alt = str_replace(['[', ']'], '', $this->alt ?: pathinfo($this->filename, PATHINFO_FILENAME));

        return "![{$alt}]({$this->url})";
    }
}
