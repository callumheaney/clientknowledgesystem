<?php

namespace Tests\Feature;

use App\Mcp\Servers\AdminServer;
use App\Mcp\Tools\Admin\ListImages;
use App\Mcp\Tools\Admin\UploadImage;
use App\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use RefreshDatabase;

    /** A 2x1 transparent PNG. */
    private function png(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAIAAAABCAYAAAD0In+KAAAAC0lEQVR42mNgAAIAAAUAAen63NgAAAAASUVORK5CYII=');
    }

    public function test_admins_can_upload_images_and_anyone_can_view_them(): void
    {
        $kb = $this->knowledgeBase();

        $response = $this->actingAs($kb['admin'])->post('/admin/media', [
            'file' => UploadedFile::fake()->createWithContent('Saved Templates.PNG', $this->png()),
            'alt' => 'The Saved Templates list',
        ], ['Accept' => 'application/json'])->assertCreated();

        $media = Media::firstOrFail();
        $this->assertSame('saved-templates.png', $media->filename);
        $this->assertSame('image/png', $media->mime_type);
        $this->assertSame([2, 1], [$media->width, $media->height]);
        $response->assertJsonPath('media.markdown', "![The Saved Templates list]({$media->url})");

        auth()->logout();
        $this->get($media->url)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($this->png(), $this->get($media->url)->getContent());

        $this->actingAs($kb['admin'])->get('/admin/media')->assertOk();
    }

    public function test_only_admins_can_upload(): void
    {
        $kb = $this->knowledgeBase();

        $this->actingAs($kb['acmeUser'])->post('/admin/media', [
            'file' => UploadedFile::fake()->createWithContent('x.png', $this->png()),
        ], ['Accept' => 'application/json'])->assertForbidden();

        $this->assertSame(0, Media::count());
    }

    public function test_files_that_are_not_images_are_rejected(): void
    {
        $kb = $this->knowledgeBase();

        $this->actingAs($kb['admin'])->post('/admin/media', [
            'file' => UploadedFile::fake()->createWithContent('evil.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('file');

        $this->assertSame(0, Media::count());
    }

    public function test_admins_can_delete_images(): void
    {
        $kb = $this->knowledgeBase();
        $media = Media::fromBytes($this->png(), 'x.png');

        $this->actingAs($kb['admin'])->delete("/admin/media/{$media->uuid}")->assertRedirect();
        $this->assertSame(0, Media::count());
        $this->get($media->url)->assertNotFound();
    }

    public function test_images_can_be_uploaded_over_mcp(): void
    {
        $kb = $this->knowledgeBase();

        AdminServer::actingAs($kb['admin'])->tool(UploadImage::class, [
            'data' => 'data:image/png;base64,'.base64_encode($this->png()),
            'filename' => 'step-one.png',
            'alt' => 'Step one',
        ])->assertOk()->assertSee('step-one.png');

        Http::fake(['example.com/*' => Http::response($this->png(), 200, ['Content-Type' => 'image/png'])]);
        AdminServer::actingAs($kb['admin'])->tool(UploadImage::class, ['url' => 'https://example.com/shots/menu.png'])
            ->assertOk()->assertSee('menu.png');

        AdminServer::actingAs($kb['admin'])->tool(UploadImage::class, ['data' => base64_encode('not an image')])->assertHasErrors();

        $this->assertSame(2, Media::count());
        AdminServer::actingAs($kb['admin'])->tool(ListImages::class, ['query' => 'step'])->assertSee('Step one')->assertDontSee('menu.png');
    }
}
