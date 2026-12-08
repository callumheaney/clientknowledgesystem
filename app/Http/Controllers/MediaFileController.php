<?php

namespace App\Http\Controllers;

use App\Models\Media;
use Illuminate\Http\Response;

/**
 * Serves guide images. Public (the uuid is unguessable) so images also show in
 * AI apps reading guides over MCP and in email previews.
 */
class MediaFileController extends Controller
{
    public function __invoke(Media $media, ?string $filename = null): Response
    {
        return response($media->bytes(), 200, [
            'Content-Type' => $media->mime_type,
            'Content-Length' => (string) $media->size,
            'Content-Disposition' => 'inline; filename="'.$media->filename.'"',
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
        ]);
    }
}
