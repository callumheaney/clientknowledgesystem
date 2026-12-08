# Client Knowledge System

A GitBook-style knowledge base for clients. Each client organisation signs in with an emailed code and sees only the guides shared with it. Guides are written in the admin backend or by AI through an admin MCP server, and clients can optionally connect their own AI apps through a read-only MCP server.

Built with Laravel 13, Inertia 2, React 19, Tailwind 4, Laravel MCP and Laravel Passport.

## Features

**Client portal**
- Passwordless sign-in for everyone: enter your email, then the 6-digit code that's emailed to you (15-minute expiry, single use, 5 attempts, rate limited). Unknown emails get the same response, so addresses can't be probed.
- GitBook-style layout: sidebar of collections and nested guides, "On this page" outline with scroll-spy, previous/next links, ⌘K / Ctrl K search, "Was this helpful?" feedback, copy-link, light/dark mode, mobile menu.
- Each organisation gets its own name, logo, accent colour and welcome message.
- **Settings → AI & MCP:** clients switch MCP access on, then connect Claude (OAuth, signing in with their email code) or create access tokens for other apps. Switching it off revokes every connection.

**Admin backend** (`/admin`)
- Organisations, with their contacts (the people who can sign in).
- Collections (sidebar sections) shared with one or more organisations. A guide is visible to an organisation only when it's published and in a collection shared with that organisation.
- Guide editor: Markdown with a toolbar, block inserter, live split preview, draft/published switch, nesting, and full revision history with restore. Edits made over MCP are marked in the history.
- "Viewing as" switcher to preview the portal exactly as any organisation sees it.
- Media: upload screenshots and GIFs (drag and drop, or paste/drop/upload straight into the guide editor) and copy their Markdown. Images are stored in the database, so they survive redeploys without object storage, and served from `/media/{uuid}/{filename}` (public, unguessable URLs, cached for a year). Clicking an image in a guide zooms it.
- Dashboard with recent edits (including AI edits) and reader feedback.
- Settings: Postmark email delivery (with a test send), admins, your own password, and admin MCP tokens.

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

## Admins and passwords

Everyone signs in with emailed codes. Admins can also have a password, so you can get in before email is set up (or if it's down): on the sign-in page choose **Admin? Sign in with a password**.

```bash
php artisan kb:admin                       # asks for email, name and password
php artisan kb:admin you@example.com --name="You" --password="at-least-12-chars"   # no prompts
php artisan kb:admin you@example.com --no-password   # admin who only uses emailed codes
```

Running it for an existing user makes them an admin and sets their password. Admins can change or remove their password under **Admin → Settings → Your password**. Password sign-in is rate limited and only works for admins.

## Email (Postmark)

Under **Admin → Settings → Email**, switch on Postmark and enter the server's **Server API token**, a From address (a verified sender signature or domain in Postmark), a From name and the message stream (`outbound` by default). Email is then sent through Postmark's SMTP server (`smtp.postmarkapp.com:587`, STARTTLS, with the token as username and password). The token is stored encrypted with `APP_KEY` and never sent back to the browser. Use **Send a test email** to check it.

When Postmark is off, the `MAIL_*` values in `.env` are used. If you run a queue worker, restart it after changing email settings.

## MCP servers

| Server | URL | Who | Tools |
|---|---|---|---|
| AIC Technologies Client Knowledge Base System MCP | `/mcp` | Clients who have switched MCP on (and whose organisation allows it) | `search-guides`, `list-guides`, `get-guide` (read-only, scoped to their organisation, published guides only) |
| AIC Technologies Client Knowledge Base System MCP (Admin) | `/mcp/admin` | Admins | `get-authoring-guide`, `list-organisations`, `get-organisation`, `create-organisation`, `update-organisation`, `add-contact`, `remove-contact`, `list-collections`, `create-collection`, `update-collection`, `delete-collection`, `list-guides`, `search-guides`, `get-guide`, `create-guide`, `update-guide`, `delete-guide`, `upload-image`, `list-images` |

The display name comes from `MCP_SERVER_NAME` (config/brand.php).

Both accept:
- **OAuth 2.1 with dynamic client registration**, for Claude.ai / Claude Desktop custom connectors and Claude Code. The user signs in with their email code and approves access.
- **Bearer tokens** created in Settings, for apps that take a JSON config.

Guides created over MCP are drafts unless the AI is asked to publish them.

```bash
# Claude Code, signing in through the browser (then run /mcp and choose Authenticate)
claude mcp add --transport http aic-kb-admin https://your-domain/mcp/admin

# or with a token
claude mcp add --transport http aic-kb-admin https://your-domain/mcp/admin --header "Authorization: Bearer TOKEN"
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
php artisan db:seed                       # Passport personal access client (+ an admin for ADMIN_EMAIL)
php artisan kb:admin                      # create your admin with a password
php artisan db:seed --class=DemoSeeder    # optional: example organisations, contacts and guides
composer run dev
```

With `MAIL_MAILER=log`, login codes appear in `storage/logs/laravel.log`. Sign in with the `ADMIN_EMAIL` address (default `admin@example.com`), or `jo@acme.test` for the demo client.

## Deploying to Laravel Cloud

1. Create the app from this repo and attach a database (MySQL or Postgres).
2. Environment variables:
   - `APP_URL` (your real domain; MCP and OAuth URLs are built from it), `APP_TIMEZONE`
   - Email can be set up in the admin afterwards (Settings → Email). Until then, `MAIL_MAILER=log` is fine.
   - `ADMIN_EMAIL`, `ADMIN_NAME`
   - `PASSPORT_PRIVATE_KEY` and `PASSPORT_PUBLIC_KEY` (**required for MCP sign-in**; without them, connecting an AI app fails). Run `php artisan kb:passport-keys --generate` (locally or in Cloud's Commands tab) and paste the two single-line values it prints. Keep them stable: changing them signs everyone out of their AI apps. Check them any time with `php artisan kb:passport-keys`; problems also show as a warning in Admin → Settings → MCP.
3. Build commands: `composer install --no-dev --optimize-autoloader` and `npm ci && npm run build`.
4. Deploy commands: `php artisan migrate --force` then `php artisan db:seed --force` (safe to re-run; it only creates the admin and the personal access client if they're missing).
5. Create your admin in the environment's **Commands** tab (or `cloud command:run` with the Laravel Cloud CLI). Prompts don't work there, so put everything on one line:

   ```bash
   php artisan kb:admin you@aictechnologies.com.au --name="Your Name" --password="a-temporary-password"
   ```

   Cloud keeps a history of commands it has run, including the password, so treat it as temporary: sign in, change it under Settings → Your password, then set up Postmark under Settings → Email.

## Tests

```bash
php artisan test
```

Covers the email-code and admin password sign-in, the `kb:admin` command, Postmark settings, (expiry, reuse, lockout, rate limits), organisation scoping in the portal, search and both MCP servers, admin CRUD and revisions, and the Markdown renderer.

## Where things live

- `app/Http/Controllers/Auth/LoginCodeController.php`: email-code sign-in
- `app/Services/KnowledgeBase.php`: everything a client can read (navigation, search, lookup), shared by the portal and the client MCP server
- `app/Services/GuideWriter.php`: creating and updating guides with revisions, shared by the admin and the admin MCP server
- `app/Support/Markdown/`: Markdown renderer and code blocks
- `app/Mcp/`: MCP servers and tools; routes in `routes/ai.php`
- `resources/js/pages/portal`, `resources/js/pages/admin`: the two UIs
