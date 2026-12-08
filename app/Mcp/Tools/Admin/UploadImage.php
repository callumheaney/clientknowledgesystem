<?php

namespace App\Mcp\Tools\Admin;

use App\Models\Media;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Throwable;

#[Description('Upload an image (screenshot, GIF) for use in guides, from a public URL or base64 data. Returns its URL and a ready-made Markdown image tag to paste into a guide. PNG, JPEG, GIF or WebP, up to 10 MB. Screenshots can also be uploaded by hand under Admin → Media.')]
class UploadImage extends AdminTool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $request->validate([
            'url' => ['nullable', 'required_without:data', 'url:http,https', 'max:2000'],
            'data' => ['nullable', 'required_without:url', 'string'],
            'filename' => ['nullable', 'string', 'max:200'],
            'alt' => ['nullable', 'string', 'max:250'],
        ]);

        try {
            if (! empty($data['data'])) {
                $base64 = preg_replace('/^data:[^;]+;base64,/', '', trim($data['data']));
                $bytes = base64_decode((string) $base64, true);

                if ($bytes === false) {
                    return Response::error('data is not valid base64.');
                }

                $filename = $data['filename'] ?? 'image';
            } else {
                $response = Http::timeout(20)->withOptions(['allow_redirects' => ['max' => 3]])->get($data['url']);

                if (! $response->successful()) {
                    return Response::error("Couldn't download the image (HTTP {$response->status()}).");
                }

                $bytes = $response->body();
                $filename = $data['filename'] ?? basename((string) parse_url($data['url'], PHP_URL_PATH)) ?: 'image';
            }

            $media = Media::fromBytes($bytes, $filename, $data['alt'] ?? null, $request->user());
        } catch (InvalidArgumentException $e) {
            return Response::error($e->getMessage());
        } catch (Throwable $e) {
            return Response::error("Couldn't upload the image: {$e->getMessage()}");
        }

        return Response::structured(['uploaded' => $media->only(['id', 'filename', 'alt', 'mime_type', 'size', 'width', 'height', 'url', 'markdown'])]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'url' => $schema->string()->description('Public URL of the image to copy into the knowledge base. Use this or data.'),
            'data' => $schema->string()->description('The image as base64 (a data: URI prefix is fine). Use this or url.'),
            'filename' => $schema->string()->description('File name, e.g. "saved-templates.png". The extension is set from the image type.'),
            'alt' => $schema->string()->description('Alt text describing the image, used in the Markdown tag.'),
        ];
    }
}
