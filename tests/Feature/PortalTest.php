<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_clients_only_see_their_organisations_collections(): void
    {
        $kb = $this->knowledgeBase();

        $this->actingAs($kb['acmeUser'])
            ->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('portal/home')
                ->where('organisation.name', 'Acme')
                ->has('navigation', 2)
                ->where('navigation', fn ($nav) => collect($nav)->pluck('title')->sort()->values()->all() === ['Acme only', 'Shared']));
    }

    public function test_clients_can_read_their_guides(): void
    {
        $kb = $this->knowledgeBase();

        $this->actingAs($kb['acmeUser'])
            ->get('/docs/acme-only/website')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('portal/guide')
                ->where('guide.title', 'Acme website editing'));

        $this->actingAs($kb['acmeUser'])->get('/docs/shared/reset-router')->assertOk();
    }

    public function test_clients_cannot_read_another_organisations_guides_or_drafts(): void
    {
        $kb = $this->knowledgeBase();

        $this->actingAs($kb['acmeUser'])->get('/docs/other-only/other')->assertNotFound();
        $this->actingAs($kb['acmeUser'])->get('/docs/acme-only/draft')->assertNotFound();
        $this->actingAs($kb['otherUser'])->get('/docs/acme-only/website')->assertNotFound();
    }

    public function test_search_is_scoped_to_the_organisation(): void
    {
        $kb = $this->knowledgeBase();

        $titles = collect($this->actingAs($kb['acmeUser'])->getJson('/search?q=router')->assertOk()->json('results'))->pluck('title');

        $this->assertContains('Reset your router', $titles);
        $this->assertContains('Acme website editing', $titles);
        $this->assertNotContains('Other router notes', $titles);
        $this->assertNotContains('Unfinished router draft', $titles);
    }

    public function test_feedback_is_recorded(): void
    {
        $kb = $this->knowledgeBase();

        $this->actingAs($kb['acmeUser'])->post('/docs/shared/reset-router/feedback', ['helpful' => true])->assertRedirect();

        $this->assertDatabaseHas('guide_feedback', ['guide_id' => $kb['sharedGuide']->id, 'user_id' => $kb['acmeUser']->id, 'helpful' => true]);
    }

    public function test_clients_cannot_reach_the_admin(): void
    {
        $kb = $this->knowledgeBase();

        $this->actingAs($kb['acmeUser'])->get('/admin')->assertForbidden();
        $this->actingAs($kb['acmeUser'])->get('/admin/guides')->assertForbidden();
        $this->actingAs($kb['acmeUser'])->post('/admin/view-as', ['organisation_id' => $kb['other']->id])->assertForbidden();
    }

    public function test_admins_can_preview_any_organisation(): void
    {
        $kb = $this->knowledgeBase();

        $this->actingAs($kb['admin'])->post('/admin/view-as', ['organisation_id' => $kb['other']->id])->assertRedirect('/');

        $this->actingAs($kb['admin'])
            ->get('/')
            ->assertInertia(fn ($page) => $page->where('organisation.name', 'Other Co')->has('organisations', 2));
        $this->actingAs($kb['admin'])->get('/docs/other-only/other')->assertOk();
    }

    public function test_clients_can_turn_mcp_on_and_off(): void
    {
        $this->personalAccessClient();
        $kb = $this->knowledgeBase();
        $user = $kb['acmeUser'];

        $this->actingAs($user)->put('/settings/mcp', ['enabled' => true])->assertRedirect();
        $this->assertTrue($user->fresh()->mcp_enabled);

        $this->actingAs($user)->post('/settings/mcp/tokens', ['name' => 'Laptop'])->assertSessionHas('token');
        $this->assertSame(1, $user->tokens()->where('revoked', false)->count());

        $this->actingAs($user)->put('/settings/mcp', ['enabled' => false]);
        $this->assertFalse($user->fresh()->mcp_enabled);
        $this->assertSame(0, $user->tokens()->where('revoked', false)->count(), 'Turning MCP off revokes tokens');
    }

    public function test_mcp_cannot_be_enabled_when_the_organisation_disallows_it(): void
    {
        $kb = $this->knowledgeBase();
        $kb['acme']->update(['mcp_allowed' => false]);

        $this->actingAs($kb['acmeUser'])->put('/settings/mcp', ['enabled' => true])->assertForbidden();
    }
}
