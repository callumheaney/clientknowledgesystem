<?php

namespace Tests\Feature;

use App\Mcp\Servers\AdminServer;
use App\Mcp\Servers\KnowledgeBaseServer;
use App\Mcp\Tools\Admin\CreateGuide;
use App\Mcp\Tools\Admin\UpdateGuide;
use App\Mcp\Tools\Client\GetGuide;
use App\Mcp\Tools\Client\ListGuides;
use App\Mcp\Tools\Client\SearchGuides;
use App\Models\Guide;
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
        $this->rpc('/mcp/admin', 'tools/list')->assertOk()->assertJsonCount(11, 'result.tools');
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
}
