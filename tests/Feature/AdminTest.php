<?php

namespace Tests\Feature;

use App\Models\Guide;
use App\Models\Organisation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_render(): void
    {
        $kb = $this->knowledgeBase();
        $admin = $kb['admin'];

        foreach (['/admin', '/admin/guides', '/admin/guides/create', "/admin/guides/{$kb['acmeGuide']->id}/edit",
            '/admin/collections', '/admin/collections/create', '/admin/organisations', '/admin/organisations/create',
            "/admin/organisations/{$kb['acme']->id}/edit", '/admin/settings'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_admins_can_create_and_update_guides_with_revisions(): void
    {
        $kb = $this->knowledgeBase();
        $collection = $kb['acmeGuide']->collection;

        $this->actingAs($kb['admin'])->post('/admin/guides', [
            'collection_id' => $collection->id,
            'title' => 'New guide',
            'content' => "## Hello\n\n{% hint style=\"info\" %}\nHi\n{% endhint %}",
            'status' => 'draft',
        ])->assertRedirect();

        $guide = Guide::where('title', 'New guide')->firstOrFail();
        $this->assertSame('new-guide', $guide->slug);
        $this->assertStringContainsString('kb-hint-info', $guide->content_html);
        $this->assertSame([['id' => 'hello', 'text' => 'Hello', 'level' => 2]], $guide->toc);
        $this->assertNull($guide->published_at);

        $this->actingAs($kb['admin'])->put("/admin/guides/{$guide->id}", [
            'collection_id' => $collection->id,
            'title' => 'New guide',
            'content' => 'Changed',
            'status' => 'published',
        ])->assertRedirect();

        $guide->refresh();
        $this->assertNotNull($guide->published_at);
        $this->assertSame(2, $guide->revisions()->count());

        $first = $guide->revisions()->reorder()->oldest('id')->first();
        $this->actingAs($kb['admin'])->post("/admin/guides/{$guide->id}/revisions/{$first->id}/restore")->assertRedirect();
        $this->assertStringContainsString('{% hint', $guide->fresh()->content);
    }

    public function test_a_parent_must_be_in_the_same_collection(): void
    {
        $kb = $this->knowledgeBase();

        $this->actingAs($kb['admin'])->post('/admin/guides', [
            'collection_id' => $kb['acmeGuide']->collection_id,
            'parent_id' => $kb['otherGuide']->id,
            'title' => 'Child',
            'status' => 'draft',
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_admins_can_manage_organisations_contacts_and_collections(): void
    {
        $kb = $this->knowledgeBase();
        $admin = $kb['admin'];

        $this->actingAs($admin)->post('/admin/organisations', ['name' => 'Harbour Cafe', 'mcp_allowed' => true])->assertRedirect();
        $org = Organisation::where('name', 'Harbour Cafe')->firstOrFail();
        $this->assertSame('harbour-cafe', $org->slug);

        $this->actingAs($admin)->post("/admin/organisations/{$org->id}/contacts", ['name' => 'Sam', 'email' => 'Sam@Harbour.test'])->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'sam@harbour.test', 'organisation_id' => $org->id]);

        $this->actingAs($admin)->post('/admin/collections', ['title' => 'Cafe POS', 'organisation_ids' => [$org->id]])->assertRedirect();
        $this->assertTrue($org->collections()->where('title', 'Cafe POS')->exists());
    }

    public function test_preview_renders_markdown(): void
    {
        $kb = $this->knowledgeBase();

        $this->actingAs($kb['admin'])
            ->postJson('/admin/guides/preview', ['content' => '**bold** <script>x</script>'])
            ->assertOk()
            ->assertJsonPath('html', '<p><strong>bold</strong> &lt;script&gt;x&lt;/script&gt;</p>');
    }
}
