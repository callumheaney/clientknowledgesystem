<?php

namespace App\Mcp\Tools\Admin;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('How to write and format guides (Markdown plus GitBook-style blocks). Read this before creating or editing guides.')]
class GetAuthoringGuide extends AdminTool
{
    public function handle(Request $request): Response
    {
        return Response::text(<<<'MD'
# Writing guides

Guides are written in GitHub-flavoured Markdown. They're read by non-technical clients, so:
- Lead with what the guide helps them do, in one or two sentences.
- Use numbered steps for procedures (or a stepper, below), one action per step.
- Name buttons and menus exactly as they appear, in **bold**.
- Keep paragraphs short. Use `##` for sections and `###` for sub-sections; they appear in the "On this page" outline. Don't add a `#` title; the guide title is shown automatically.
- Put the guide's one-line summary in the `description` field, not in the content.

## Supported blocks

### Hints (callouts)
Styles: info, success, warning, danger.

{% hint style="info" %}
Your changes go live as soon as you click **Update**.
{% endhint %}

GitHub alert syntax also works:

> [!WARNING]
> This permanently deletes the mailbox.

### Stepper (numbered steps with headings)
{% stepper %}
{% step %}
### Open the dashboard
Log in at https://example.com/wp-admin.
{% endstep %}
{% step %}
### Add a new page
Click **Pages → Add New**.
{% endstep %}
{% endstepper %}

### Tabs (e.g. per device or app)
{% tabs %}
{% tab title="Outlook" %}
Steps for Outlook…
{% endtab %}
{% tab title="iPhone" %}
Steps for iPhone…
{% endtab %}
{% endtabs %}

### Code blocks (with optional title)
```bash title="Terminal"
php artisan migrate
```

### Embeds
{% embed url="https://www.youtube.com/watch?v=VIDEO_ID" %}
YouTube, Vimeo and Loom URLs play inline; other URLs show as a link card.

### Images and GIFs
Screenshots make guides much easier to follow. Upload each image with the `upload-image` tool (or under Admin → Media) and paste the Markdown it returns on its own line, right after the step it illustrates:

![The Saved Templates list](https://kb.example.com/media/…/saved-templates.png)

Use GIFs for short click-throughs. Write alt text that says what the picture shows.

### Also supported
Tables, task lists, links, inline `code`.

Raw HTML is not rendered (it's shown as text), so use the blocks above instead.
MD);
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
