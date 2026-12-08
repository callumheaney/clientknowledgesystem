<?php

namespace Database\Seeders;

use App\Models\Collection;
use App\Models\Organisation;
use App\Models\User;
use App\Services\GuideWriter;
use Illuminate\Database\Seeder;

/**
 * Example organisation, contact and guides. Run with: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(GuideWriter $writer): void
    {
        $admin = User::where('is_admin', true)->first();

        $acme = Organisation::firstOrCreate(['slug' => 'acme-plumbing'], [
            'name' => 'Acme Plumbing',
            'accent_color' => '#2563eb',
            'welcome_message' => 'Guides for managing your website, email and online tools. Can\'t find something? Reply to any of our emails and we\'ll help.',
        ]);

        $harbour = Organisation::firstOrCreate(['slug' => 'harbour-cafe'], [
            'name' => 'Harbour Cafe',
            'accent_color' => '#0f766e',
        ]);

        User::firstOrCreate(['email' => 'jo@acme.test'], ['name' => 'Jo Citizen', 'organisation_id' => $acme->id]);
        User::firstOrCreate(['email' => 'sam@harbour.test'], ['name' => 'Sam Harbour', 'organisation_id' => $harbour->id]);

        $start = Collection::firstOrCreate(['slug' => 'getting-started'], ['title' => 'Getting started', 'icon' => 'rocket', 'position' => 0, 'description' => 'The basics of your knowledge base.']);
        $website = Collection::firstOrCreate(['slug' => 'website'], ['title' => 'Your website', 'icon' => 'globe', 'position' => 1, 'description' => 'Editing pages, posts and images in WordPress.']);
        $email = Collection::firstOrCreate(['slug' => 'email'], ['title' => 'Email', 'icon' => 'mail', 'position' => 2, 'description' => 'Setting up and using your business email.']);

        $start->organisations()->syncWithoutDetaching([$acme->id, $harbour->id]);
        $website->organisations()->syncWithoutDetaching([$acme->id]);
        $email->organisations()->syncWithoutDetaching([$acme->id, $harbour->id]);

        if ($start->guides()->exists()) {
            return;
        }

        $welcome = $writer->create([
            'collection_id' => $start->id,
            'title' => 'Welcome',
            'description' => 'What this knowledge base is and how to find your way around.',
            'status' => 'published',
            'content' => <<<'MD'
This is your knowledge base: step-by-step guides written for your business. Everything here is specific to your setup.

## Finding a guide

Use the sidebar to browse by topic, or press **Ctrl K** (**⌘ K** on a Mac) to search.

{% hint style="info" %}
Guides are updated as things change. The date at the bottom of each page shows when it was last updated.
{% endhint %}

## Using it with AI

You can connect AI assistants such as Claude to this knowledge base, so they can answer questions using these guides. Turn it on under **Settings → AI & MCP**.

> [!TIP]
> Once connected, try asking: *"How do I add a new page to our website?"*
MD,
        ], $admin);

        $writer->create([
            'collection_id' => $start->id,
            'parent_id' => $welcome->id,
            'title' => 'Signing in',
            'description' => 'How the email login code works.',
            'status' => 'published',
            'content' => <<<'MD'
There's no password to remember. Each time you sign in we email you a one-time code.

{% stepper %}
{% step %}
### Enter your email
Go to the knowledge base and enter the email address we have on file for you.
{% endstep %}
{% step %}
### Check your inbox
You'll get an email with a 6-digit code. It expires after 15 minutes.
{% endstep %}
{% step %}
### Enter the code
Type or paste the code and click **Sign in**. You'll stay signed in on that device.
{% endstep %}
{% endstepper %}

{% hint style="warning" %}
Didn't get the email? Check your junk folder, then request a new code.
{% endhint %}
MD,
        ], $admin);

        $writer->create([
            'collection_id' => $website->id,
            'title' => 'Edit a page',
            'description' => 'Change text and images on any page of your website.',
            'status' => 'published',
            'content' => <<<'MD'
## Before you start

You'll need your WordPress login. If you don't have one, ask us and we'll set it up.

## Edit the page

1. Log in at `https://yourwebsite.com.au/wp-admin`.
2. Go to **Pages** and hover over the page you want to change.
3. Click **Edit with Elementor**.
4. Click any text to change it, or click an image and choose **Choose Image** to replace it.
5. Click **Update** (bottom left) to publish your changes.

{% hint style="success" %}
Changes are live as soon as you click **Update**. You can undo them from **History** (the clock icon).
{% endhint %}

## Image sizes

| Where | Recommended size |
|---|---|
| Page banner | 1920 × 800 px |
| Blog featured image | 1200 × 630 px |
| Logo | 400 × 120 px (PNG) |
MD,
        ], $admin);

        $writer->create([
            'collection_id' => $email->id,
            'title' => 'Set up email on your devices',
            'description' => 'Add your business email account to your phone or computer.',
            'status' => 'published',
            'content' => <<<'MD'
Pick your device below. You'll need your email address and password.

{% tabs %}
{% tab title="iPhone" %}
1. Open **Settings → Mail → Accounts → Add Account**.
2. Choose **Other → Add Mail Account**.
3. Enter your name, email address and password, then tap **Next**.
4. Use these server settings when asked.
{% endtab %}
{% tab title="Outlook" %}
1. Open Outlook and choose **File → Add Account**.
2. Enter your email address and click **Advanced options → Let me set up my account manually**.
3. Choose **IMAP** and enter the settings below.
{% endtab %}
{% tab title="Android" %}
1. Open **Gmail → Settings → Add account → Other**.
2. Enter your email address and choose **Personal (IMAP)**.
3. Enter your password and the settings below.
{% endtab %}
{% endtabs %}

## Server settings

```text title="Incoming (IMAP)"
Server: mail.yourdomain.com.au
Port: 993
Security: SSL/TLS
```

```text title="Outgoing (SMTP)"
Server: mail.yourdomain.com.au
Port: 465
Security: SSL/TLS
```

{% hint style="danger" %}
Never share your email password with anyone who calls or emails asking for it, even if they say they're from us.
{% endhint %}
MD,
        ], $admin);

        $writer->create([
            'collection_id' => $email->id,
            'title' => 'Spam and junk mail',
            'description' => 'What to do when legitimate email ends up in junk.',
            'status' => 'draft',
            'content' => "## Coming soon\n\nThis guide is still being written.",
        ], $admin);
    }
}
