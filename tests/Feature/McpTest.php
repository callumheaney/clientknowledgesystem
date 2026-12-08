<?php

namespace Tests\Feature;

use App\Mcp\Servers\AdminServer;
use App\Mcp\Servers\KnowledgeBaseServer;
use App\Mcp\Tools\Admin\AddContact;
use App\Mcp\Tools\Admin\CreateGuide;
use App\Mcp\Tools\Admin\CreateOrganisation;
use App\Mcp\Tools\Admin\DeleteCollection;
use App\Mcp\Tools\Admin\GetOrganisation;
use App\Mcp\Tools\Admin\RemoveContact;
use App\Mcp\Tools\Admin\UpdateGuide;
use App\Mcp\Tools\Admin\UpdateOrganisation;
use App\Mcp\Tools\Client\GetGuide;
use App\Mcp\Tools\Client\ListGuides;
use App\Mcp\Tools\Client\SearchGuides;
use App\Models\Collection;
use App\Models\Guide;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class McpTest extends TestCase
{
    use RefreshDatabase;

    private function rpc(string $url, string $method, array $params = [])
    {
        return $this->postJson($url, ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params], [
            'Accept' => 'application/json, text/event-stream',
            'MCP-Protocol-Version' => '2025-06-18',
        ]);
    }

    public function test_client_server_requires_a_token(): void
    {
        $this->rpc('/mcp', 'tools/list')->assertUnauthorized()->assertHeader('WWW-Authenticate');
    }

    public function test_client_server_requires_mcp_to_be_switched_on(): void
    {
        $kb = $this->knowledgeBase();
        Passport::actingAs($kb['acmeUser'], ['mcp:use']);

        $this->rpc('/mcp', 'tools/list')->assertForbidden();

        $kb['acmeUser']->update(['mcp_enabled' => true]);
        $this->rpc('/mcp', 'tools/list')->assertOk()->assertJsonCount(3, 'result.tools');
    }

    public function test_client_server_respects_the_organisation_switch(): void
    {
        $kb = $this->knowledgeBase();
        $kb['acmeUser']->update(['mcp_enabled' => true]);
        $kb['acme']->update(['mcp_allowed' => false]);
        Passport::actingAs($kb['acmeUser']->fresh(), ['mcp:use']);

        $this->rpc('/mcp', 'tools/list')->assertForbidden();
    }

    public function test_client_tools_are_scoped_to_the_organisation(): void
    {
        $kb = $this->knowledgeBase();
        $user = $kb['acmeUser'];

        KnowledgeBaseServer::actingAs($user)->tool(SearchGuides::class, ['query' => 'router'])
            ->assertOk()
            ->assertSee('Reset your router')
            ->assertSee('Acme website editing')
            ->assertDontSee('Other router notes')
            ->assertDontSee('Unfinished router draft');

        KnowledgeBaseServer::actingAs($user)->tool(ListGuides::class)->assertSee('Acme only')->assertDontSee('Other only');

        KnowledgeBaseServer::actingAs($user)->tool(GetGuide::class, ['guide' => 'shared/reset-router'])->assertSee('Unplug the router.');
        KnowledgeBaseServer::actingAs($user)->tool(GetGuide::class, ['guide' => (string) $kb['otherGuide']->id])->assertHasErrors();
        KnowledgeBaseServer::actingAs($user)->tool(GetGuide::class, ['guide' => (string) $kb['draft']->id])->assertHasErrors();
        KnowledgeBaseServer::actingAs($user)->tool(GetGuide::class, ['guide' => 'http://localhost/docs/acme-only/website'])->assertSee('Acme secret router notes');
    }

    public function test_admin_server_is_admins_only(): void
    {
        $kb = $this->knowledgeBase();
        $kb['acmeUser']->update(['mcp_enabled' => true]);

        Passport::actingAs($kb['acmeUser'], ['mcp:use']);
        $this->rpc('/mcp/admin', 'tools/list')->assertForbidden();

        Passport::actingAs($kb['admin'], ['mcp:use']);
        $this->rpc('/mcp/admin', 'tools/list')->assertOk()->assertJsonCount(17, 'result.tools');
    }

    public function test_admins_can_create_and_update_guides_over_mcp(): void
    {
        $kb = $this->knowledgeBase();
        $collectionId = $kb['acmeGuide']->collection_id;

        AdminServer::actingAs($kb['admin'])->tool(CreateGuide::class, [
            'collection_id' => $collectionId,
            'title' => 'Written by AI',
            'content' => "## Step one\n\nDo the thing.",
        ])->assertOk()->assertSee('Written by AI');

        $guide = Guide::where('title', 'Written by AI')->firstOrFail();
        $this->assertSame('draft', $guide->status, 'MCP guides default to drafts');
        $this->assertSame('mcp', $guide->revisions()->first()->source);
        $this->assertSame($kb['admin']->id, $guide->created_by);

        AdminServer::actingAs($kb['admin'])->tool(UpdateGuide::class, ['id' => $guide->id, 'status' => 'published'])->assertOk();
        $this->assertTrue($guide->fresh()->isPublished());

        // Now visible to the organisation's client.
        KnowledgeBaseServer::actingAs($kb['acmeUser'])->tool(SearchGuides::class, ['query' => 'thing'])->assertSee('Written by AI');
        KnowledgeBaseServer::actingAs($kb['otherUser'])->tool(SearchGuides::class, ['query' => 'thing'])->assertDontSee('Written by AI');
    }

    public function test_create_guide_validates_input(): void
    {
        $kb = $this->knowledgeBase();

        AdminServer::actingAs($kb['admin'])->tool(CreateGuide::class, ['collection_id' => 999, 'title' => 'x', 'content' => 'y'])->assertHasErrors();
    }

    public function test_admins_can_set_up_an_organisation_with_collections_and_contacts(): void
    {
        $kb = $this->knowledgeBase();
        $admin = $kb['admin'];
        $shared = Collection::where('slug', 'shared')->first();

        AdminServer::actingAs($admin)->tool(CreateOrganisation::class, [
            'name' => 'Harbour Cafe',
            'accent_color' => '#0f766e',
            'collection_ids' => [$shared->id],
            'contacts' => [['name' => 'Sam', 'email' => 'Sam@Harbour.test'], ['name' => 'Lee', 'email' => 'lee@harbour.test']],
        ])->assertOk()->assertSee('Harbour Cafe')->assertSee('sam@harbour.test');

        $org = Organisation::where('name', 'Harbour Cafe')->firstOrFail();
        $this->assertSame('harbour-cafe', $org->slug);
        $this->assertSame(2, $org->users()->count());
        $this->assertTrue($org->collections()->whereKey($shared->id)->exists());

        // The new contact sees the shared collection's guides straight away.
        KnowledgeBaseServer::actingAs(User::where('email', 'sam@harbour.test')->first())
            ->tool(SearchGuides::class, ['query' => 'router'])->assertSee('Reset your router')->assertDontSee('Acme website editing');

        AdminServer::actingAs($admin)->tool(UpdateOrganisation::class, ['id' => $org->id, 'add_collection_ids' => [$kb['acmeGuide']->collection_id], 'welcome_message' => 'Hi!'])->assertOk();
        $this->assertSame(2, $org->collections()->count());
        $this->assertSame('Hi!', $org->fresh()->welcome_message);

        AdminServer::actingAs($admin)->tool(UpdateOrganisation::class, ['id' => $org->id, 'remove_collection_ids' => [$shared->id]])->assertOk();
        $this->assertSame(1, $org->collections()->count());

        AdminServer::actingAs($admin)->tool(GetOrganisation::class, ['id' => $org->id])->assertSee('lee@harbour.test');
    }

    public function test_creating_an_organisation_with_a_taken_email_creates_nothing(): void
    {
        $kb = $this->knowledgeBase();

        AdminServer::actingAs($kb['admin'])->tool(CreateOrganisation::class, [
            'name' => 'Dupe Co',
            'contacts' => [['name' => 'Jo', 'email' => 'JO@acme.test']],
        ])->assertHasErrors();

        $this->assertFalse(Organisation::where('name', 'Dupe Co')->exists());
    }

    public function test_admins_can_add_and_remove_contacts(): void
    {
        $kb = $this->knowledgeBase();
        $admin = $kb['admin'];

        AdminServer::actingAs($admin)->tool(AddContact::class, ['organisation_id' => $kb['acme']->id, 'name' => 'Pat', 'email' => 'pat@acme.test'])->assertOk()->assertSee('pat@acme.test');
        AdminServer::actingAs($admin)->tool(AddContact::class, ['organisation_id' => $kb['acme']->id, 'name' => 'Jo again', 'email' => 'jo@acme.test'])->assertHasErrors();

        // Wrong organisation: not found. Right one, by email: removed.
        AdminServer::actingAs($admin)->tool(RemoveContact::class, ['organisation_id' => $kb['other']->id, 'contact' => 'pat@acme.test'])->assertHasErrors();
        AdminServer::actingAs($admin)->tool(RemoveContact::class, ['organisation_id' => $kb['acme']->id, 'contact' => 'PAT@acme.test'])->assertOk();
        $this->assertFalse(User::where('email', 'pat@acme.test')->exists());
    }

    public function test_deleting_a_collection_with_guides_needs_confirmation(): void
    {
        $kb = $this->knowledgeBase();
        $collection = $kb['acmeGuide']->collection;

        AdminServer::actingAs($kb['admin'])->tool(DeleteCollection::class, ['id' => $collection->id])->assertHasErrors();
        $this->assertTrue(Collection::whereKey($collection->id)->exists());

        AdminServer::actingAs($kb['admin'])->tool(DeleteCollection::class, ['id' => $collection->id, 'delete_guides' => true])->assertOk();
        $this->assertFalse(Collection::whereKey($collection->id)->exists());
    }
}
