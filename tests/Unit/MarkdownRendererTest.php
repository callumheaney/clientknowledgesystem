<?php

namespace Tests\Unit;

use App\Support\Markdown\MarkdownRenderer;
use Tests\TestCase;

class MarkdownRendererTest extends TestCase
{
    private function render(string $markdown): array
    {
        return app(MarkdownRenderer::class)->render($markdown);
    }

    public function test_it_escapes_raw_html(): void
    {
        $html = $this->render('<script>alert(1)</script> <img src=x onerror=alert(1)>')['html'];

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<img', $html);
    }

    public function test_loom_videos_play_inline(): void
    {
        $html = $this->render('{% embed url="https://www.loom.com/share/9916bdc330bb466881d30867148885ab?sid=abc" %}')['html'];

        $this->assertStringContainsString('src="https://www.loom.com/embed/9916bdc330bb466881d30867148885ab?', $html);
    }

    public function test_tables_are_wrapped_so_they_can_scroll_on_small_screens(): void
    {
        $html = $this->render("| Tab | ID |\n|---|---|\n| Job Search | 524 |")['html'];

        $this->assertStringContainsString('<div class="kb-table"><table>', $html);
    }

    public function test_it_renders_gitbook_hints_and_github_alerts(): void
    {
        $html = $this->render("{% hint style=\"warning\" %}\nCareful\n{% endhint %}\n\n> [!TIP]\n> Nice")['html'];

        $this->assertStringContainsString('kb-hint kb-hint-warning', $html);
        $this->assertStringContainsString('kb-hint kb-hint-success', $html);
        $this->assertStringContainsString('<p>Careful</p>', $html);
    }

    public function test_it_renders_tabs_with_nested_blocks(): void
    {
        $html = $this->render("{% tabs %}\n{% tab title=\"Mac\" %}\n**Hi**\n\n{% hint style=\"info\" %}\nNested\n{% endhint %}\n{% endtab %}\n{% tab title=\"PC\" %}\nPC\n{% endtab %}\n{% endtabs %}")['html'];

        $this->assertStringContainsString('<button type="button" class="kb-tab" data-tab="0" data-active>Mac</button>', $html);
        $this->assertStringContainsString('kb-hint-info', $html);
        $this->assertStringNotContainsString('KBX', $html);
    }

    public function test_it_renders_steppers_and_builds_a_toc(): void
    {
        $result = $this->render("## Intro\n\n{% stepper %}\n{% step %}\n### One\nA\n{% endstep %}\n{% endstepper %}\n\n### Details");

        $this->assertStringContainsString('kb-stepper', $result['html']);
        $this->assertSame(['intro', 'details'], array_column($result['toc'], 'id'));
    }

    public function test_code_blocks_get_titles_and_highlighting(): void
    {
        $html = $this->render("```php title=\"routes/web.php\"\n<?php echo 1;\n```")['html'];

        $this->assertStringContainsString('routes/web.php', $html);
        $this->assertStringContainsString('hl-keyword', $html);
        $this->assertStringContainsString('data-copy-code', $html);
    }

    public function test_embeds_only_allow_http_urls(): void
    {
        $this->assertStringContainsString('youtube-nocookie.com/embed/abc123def', $this->render('{% embed url="https://youtu.be/abc123def" %}')['html']);
        $this->assertStringNotContainsString('javascript', $this->render('{% embed url="javascript:alert(1)" %}')['html']);
    }
}
