# Client Knowledge System

A GitBook-style knowledge base for clients. Each client organisation signs in with an emailed code and sees only the guides shared with it. Guides are written in the admin backend or by AI through an admin MCP server, and clients can optionally connect their own AI apps through a read-only MCP server.

Built with Laravel 13, Inertia 2, React 19, Tailwind 4, Laravel MCP and Laravel Passport.

## Features

**Client portal**
- Passwordless sign-in: enter your email, then the 6-digit code that's emailed to you (15-minute expiry, single use, 5 attempts, rate limited). Unknown emails get the same response, so addresses can't be probed.
- GitBook-style layout: sidebar of collections and nested guides, "On this page" outline with scroll-spy, previous/next links, ⌘K / Ctrl K search, "Was this helpful?" feedback, copy-link, light/dark mode, mobile menu.
- Each organisation gets its own name, logo, accent colour and welcome message.
- **Settings → AI & MCP:** clients switch MCP access on, then connect Claude (OAuth, signing in with their email code) or create access tokens for other apps. Switching it off revokes every connection.

**Admin backend** (`/admin`)
- Organisations, with their contacts (the people who can sign in).
- Collections (sidebar sections) shared with one or more organisations. A guide is visible to an organisation only when it's published and in a collection shared with that organisation.
- Guide editor: Markdown with a toolbar, block inserter, live split preview, draft/published switch, nesting, and full revision history with restore. Edits made over MCP are marked in the history.
- "Viewing as" switcher to preview the portal exactly as any organisation sees it.
- Dashboard with recent edits (including AI edits) and reader feedback.
- Admins management and admin MCP tokens.

**Guide formatting** (Markdown plus GitBook blocks)

```
{% hint style="info|success|warning|danger" %} … {% endhint %}
> [!NOTE] / [!TIP] / [!WARNING] / [!CAUTION]      (GitHub alerts)
{% stepper %}{% step %} … {% endstep %}{% endstepper %}
{% tabs %}{% tab title="Mac" %} … {% endtab %}{% endtabs %}
{% embed url="https://youtube.com/watch?v=…" %}
```

Code fences take an optional title (` ```php title="routes/web.php" `) and get syntax highlighting and a copy button.

Raw HTML in guides is escaped, so content written over MCP can't inject scripts. Rendered HTML and the outline are cached on the guide when it's saved.

## MCP servers

| Server | URL | Who | Tools |
|---|---|---|---|
| Knowledge Base | `/mcp` | Clients who have switched MCP on (and whose organisation allows it) | `search-guides`, `list-guides`, `get-guide` (read-only, scoped to their organisation, published guides only) |
| Knowledge Base Admin | `/mcp/admin` | Admins | `get-authoring-guide`, `list-organisations`, `list-collections`, `create-collection`, `update-collection`, `list-guides`, `search-guides`, `get-guide`, `create-guide`, `update-guide`, `delete-guide` |

Both accept:
- **OAuth 2.1 with dynamic client registration**, for Claude.ai / Claude Desktop custom connectors and Claude Code. The user signs in with their email code and approves access.
- **Bearer tokens** created in Settings, for apps that take a JSON config.

Guides created over MCP are drafts unless the AI is asked to publish them.

```bash
# Claude Code, signing in through the browser (then run /mcp and choose Authenticate)
claude mcp add --transport http kb-admin https://your-domain/mcp/admin

# or with a token
claude mcp add --transport http kb-admin https://your-domain/mcp/admin --header "Authorization: Bearer TOKEN"
```

OAuth redirects are limited to the domains in `MCP_REDIRECT_DOMAINS` (Claude and localhost by default) and the schemes in `MCP_CUSTOM_SCHEMES`.

## Local setup

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan passport:keys
php artisan db:seed                       # first admin (ADMIN_EMAIL) + Passport personal access client
php artisan db:seed --class=DemoSeeder    # optional: example organisations, contacts and guides
composer run dev
```

With `MAIL_MAILER=log`, login codes appear in `storage/logs/laravel.log`. Sign in with the `ADMIN_EMAIL` address (default `admin@example.com`), or `jo@acme.test` for the demo client.

## Deploying to Laravel Cloud

1. Create the app from this repo and attach a database (MySQL or Postgres).
2. Environment variables:
   - `APP_URL` (your real domain; MCP and OAuth URLs are built from it), `APP_TIMEZONE`
   - `MAIL_MAILER=postmark`, `POSTMARK_API_KEY`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`
   - `ADMIN_EMAIL`, `ADMIN_NAME`
   - `PASSPORT_PRIVATE_KEY` and `PASSPORT_PUBLIC_KEY`: run `php artisan passport:keys` locally and paste the contents of `storage/oauth-private.key` and `storage/oauth-public.key`. Keep these stable: changing them signs everyone out of their AI apps.
3. Build commands: `composer install --no-dev --optimize-autoloader` and `npm ci && npm run build`.
4. Deploy commands: `php artisan migrate --force` then `php artisan db:seed --force` (safe to re-run; it only creates the admin and the personal access client if they're missing).

## Tests

```bash
php artisan test
```

Covers the email-code login (expiry, reuse, lockout, rate limits), organisation scoping in the portal, search and both MCP servers, admin CRUD and revisions, and the Markdown renderer.

## Where things live

- `app/Http/Controllers/Auth/LoginCodeController.php`: email-code sign-in
- `app/Services/KnowledgeBase.php`: everything a client can read (navigation, search, lookup), shared by the portal and the client MCP server
- `app/Services/GuideWriter.php`: creating and updating guides with revisions, shared by the admin and the admin MCP server
- `app/Support/Markdown/`: Markdown renderer and code blocks
- `app/Mcp/`: MCP servers and tools; routes in `routes/ai.php`
- `public/images/brand/`, `config/brand.php`: AIC Technologies logos (colour, white for dark mode, square mark) and the favicon
- `resources/js/pages/portal`, `resources/js/pages/admin`: the two UIs
