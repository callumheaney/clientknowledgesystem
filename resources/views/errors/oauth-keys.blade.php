<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AI app sign-in isn't set up yet · {{ config('app.name') }}</title>
    <style>
        body { font-family: ui-sans-serif, system-ui, sans-serif; background: #f8fafc; color: #1e293b; display: grid; place-items: center; min-height: 100vh; margin: 0; padding: 1.5rem; }
        .card { max-width: 32rem; background: #fff; border: 1px solid #e2e8f0; border-radius: 1rem; padding: 2rem; }
        h1 { font-size: 1.25rem; margin: 0 0 .75rem; }
        p { line-height: 1.6; color: #475569; }
        code { background: #f1f5f9; padding: .1rem .35rem; border-radius: .3rem; font-size: .9em; }
    </style>
</head>
<body>
    <div class="card">
        <h1>AI app sign-in isn't set up on this server yet</h1>
        <p>You can't connect an AI app to {{ config('app.name') }} until this is fixed. Please let the site's administrators know.</p>
        <p><strong>For admins:</strong> {{ str_replace('`', '', $status['message']) }}</p>
        <p>Run <code>php artisan kb:passport-keys</code> to check, or see Admin → Settings → MCP.</p>
    </div>
</body>
</html>
