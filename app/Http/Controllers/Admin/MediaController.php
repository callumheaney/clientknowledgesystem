<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class MediaController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/media/index', [
            'media' => Media::latest('id')
                ->get(['id', 'uuid', 'filename', 'alt', 'mime_type', 'size', 'width', 'height', 'created_at']),
        ]);
    }

    /**
     * Upload one image. Answers JSON (for the editor and the media page), so it can be
     * called with fetch and several files can be sent one after another.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:'.(Media::MAX_BYTES / 1024)],
            'alt' => ['nullable', 'string', 'max:250'],
        ]);

        $file = $request->file('file');

        try {
            $media = Media::fromBytes(
                (string) file_get_contents($file->getRealPath()),
                $file->getClientOriginalName(),
                $request->input('alt'),
                $request->user(),
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        return response()->json(['media' => $media->only(['id', 'uuid', 'filename', 'alt', 'mime_type', 'size', 'width', 'height', 'url', 'markdown'])], 201);
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        $data = $request->validate(['alt' => ['nullable', 'string', 'max:250']]);
        $media->update(['alt' => $data['alt'] ?? null]);

        return back()->with('success', 'Image updated.');
    }

    public function destroy(Media $media): RedirectResponse
    {
        $media->delete();

        return back()->with('success', 'Image deleted. Guides that used it will show a broken image.');
    }
}
