<?php

use App\Support\Markdown\MarkdownRenderer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Guide HTML is rendered when a guide is saved. Re-render existing guides so they pick
     * up renderer changes (tables are now wrapped in a scrollable .kb-table box).
     * Updates the columns directly so guides keep their "last updated" date and no
     * revision is recorded.
     */
    public function up(): void
    {
        $renderer = app(MarkdownRenderer::class);

        DB::table('guides')->select(['id', 'content'])->orderBy('id')->each(function ($guide) use ($renderer) {
            $rendered = $renderer->render((string) $guide->content);

            DB::table('guides')->where('id', $guide->id)->update([
                'content_html' => $rendered['html'],
                'toc' => json_encode($rendered['toc']),
            ]);
        });
    }

    public function down(): void
    {
        //
    }
};
