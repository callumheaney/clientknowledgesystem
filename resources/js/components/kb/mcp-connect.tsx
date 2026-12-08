import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { type McpToken, type SharedData } from '@/types';
import { router, useForm, usePage } from '@inertiajs/react';
import { Check, Copy, KeyRound, Link2, Plug } from 'lucide-react';
import { type FormEvent, useState } from 'react';

const dateFormat = new Intl.DateTimeFormat(undefined, { day: 'numeric', month: 'short', year: 'numeric' });

export function CopyField({ value, label, multiline = false }: { value: string; label?: string; multiline?: boolean }) {
    const [copied, setCopied] = useState(false);

    const copy = () =>
        navigator.clipboard?.writeText(value).then(() => {
            setCopied(true);
            window.setTimeout(() => setCopied(false), 1500);
        });

    return (
        <div className="relative">
            {label && <div className="text-muted-foreground mb-1 text-xs font-medium">{label}</div>}
            <div className="bg-muted flex items-start gap-2 rounded-md border">
                {multiline ? (
                    <pre className="min-w-0 flex-1 overflow-x-auto px-3 py-2.5 font-mono text-xs leading-relaxed">{value}</pre>
                ) : (
                    <code className="min-w-0 flex-1 truncate px-3 py-2.5 font-mono text-xs">{value}</code>
                )}
                <button
                    type="button"
                    onClick={copy}
                    className="text-muted-foreground hover:text-foreground m-1 shrink-0 rounded p-1.5"
                    aria-label={`Copy ${label ?? 'value'}`}
                >
                    {copied ? <Check className="size-4 text-green-600" /> : <Copy className="size-4" />}
                </button>
            </div>
        </div>
    );
}

interface McpConnectProps {
    serverUrl: string;
    serverName: string;
    /** Short identifier for the Claude Code command and JSON config. */
    cliName?: string;
    tokens: McpToken[];
    createTokenUrl: string;
    revokeTokenUrl: (id: string) => string;
    /** Explain that Claude.ai will ask them to sign in with the email code. */
    oauthNote?: string;
}

export function McpConnect({ serverUrl, serverName, cliName, tokens, createTokenUrl, revokeTokenUrl, oauthNote }: McpConnectProps) {
    const slug =
        cliName ??
        serverName
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-|-$/g, '');
    const { flash } = usePage<SharedData>().props;
    const form = useForm({ name: '' });
    const newToken = flash.token ?? null;
    const exampleToken = newToken ?? 'YOUR_TOKEN';

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(createTokenUrl, { preserveScroll: true, onSuccess: () => form.reset() });
    };

    const revoke = (token: McpToken) => {
        if (window.confirm(`Revoke access for "${token.name}"? Anything using it will stop working.`)) {
            router.delete(revokeTokenUrl(token.id), { preserveScroll: true });
        }
    };

    return (
        <div className="space-y-8">
            <CopyField label="Server URL" value={serverUrl} />

            <Tabs defaultValue="claude">
                <TabsList>
                    <TabsTrigger value="claude">Claude</TabsTrigger>
                    <TabsTrigger value="code">Claude Code</TabsTrigger>
                    <TabsTrigger value="other">Other apps</TabsTrigger>
                </TabsList>
                <TabsContent value="claude" className="mt-3 space-y-2 text-sm">
                    <ol className="text-muted-foreground list-decimal space-y-1.5 pl-5">
                        <li>
                            In Claude (web or desktop), open <strong className="text-foreground">Settings → Connectors</strong> and choose{' '}
                            <strong className="text-foreground">Add custom connector</strong>.
                        </li>
                        <li>
                            Name it <strong className="text-foreground">{serverName}</strong> and paste the server URL above.
                        </li>
                        <li>
                            Click <strong className="text-foreground">Connect</strong>.{' '}
                            {oauthNote ?? 'You will be asked to sign in here with your email code and approve access.'}
                        </li>
                    </ol>
                    <p className="text-muted-foreground">No token is needed for this option.</p>
                </TabsContent>
                <TabsContent value="code" className="mt-3 space-y-3 text-sm">
                    <p className="text-muted-foreground">Sign in through the browser (recommended):</p>
                    <CopyField value={`claude mcp add --transport http ${slug} ${serverUrl}`} />
                    <p className="text-muted-foreground">
                        Then run <code className="bg-muted rounded px-1">/mcp</code> in Claude Code and choose Authenticate. Or use a token from
                        below:
                    </p>
                    <CopyField
                        multiline
                        value={`claude mcp add --transport http ${slug} ${serverUrl} \\\n  --header "Authorization: Bearer ${exampleToken}"`}
                    />
                </TabsContent>
                <TabsContent value="other" className="mt-3 space-y-3 text-sm">
                    <p className="text-muted-foreground">
                        For apps that take a JSON MCP config (Cursor, VS Code, Windsurf and others), create a token below and use:
                    </p>
                    <CopyField
                        multiline
                        value={JSON.stringify(
                            {
                                mcpServers: {
                                    [slug]: {
                                        type: 'http',
                                        url: serverUrl,
                                        headers: { Authorization: `Bearer ${exampleToken}` },
                                    },
                                },
                            },
                            null,
                            2,
                        )}
                    />
                </TabsContent>
            </Tabs>

            {newToken && (
                <div className="rounded-lg border border-amber-300 bg-amber-50 p-4 dark:border-amber-800 dark:bg-amber-950/40">
                    <p className="mb-2 text-sm font-medium">Copy your new token now. For security it won't be shown again.</p>
                    <CopyField value={newToken} />
                </div>
            )}

            <div>
                <h3 className="mb-1 flex items-center gap-2 text-sm font-semibold">
                    <KeyRound className="size-4" /> Access tokens
                </h3>
                <p className="text-muted-foreground mb-3 text-sm">For apps that can't sign in through the browser. Tokens last a year.</p>
                <form onSubmit={submit} className="flex flex-wrap items-start gap-2">
                    <div className="min-w-48 flex-1">
                        <Label htmlFor="token-name" className="sr-only">
                            Token name
                        </Label>
                        <Input
                            id="token-name"
                            value={form.data.name}
                            onChange={(e) => form.setData('name', e.target.value)}
                            placeholder="Token name, e.g. Cursor on work laptop"
                            required
                        />
                        <InputError message={form.errors.name} className="mt-1" />
                    </div>
                    <Button type="submit" disabled={form.processing}>
                        Create token
                    </Button>
                </form>
            </div>

            <div>
                <h3 className="mb-3 flex items-center gap-2 text-sm font-semibold">
                    <Plug className="size-4" /> Connected apps and tokens
                </h3>
                {tokens.length === 0 ? (
                    <p className="text-muted-foreground rounded-lg border border-dashed p-4 text-sm">Nothing is connected yet.</p>
                ) : (
                    <ul className="divide-y rounded-lg border">
                        {tokens.map((token) => (
                            <li key={token.id} className="flex items-center gap-3 px-4 py-3 text-sm">
                                {token.type === 'oauth' ? (
                                    <Link2 className="text-muted-foreground size-4 shrink-0" />
                                ) : (
                                    <KeyRound className="text-muted-foreground size-4 shrink-0" />
                                )}
                                <div className="min-w-0 flex-1">
                                    <div className="truncate font-medium">{token.name}</div>
                                    <div className="text-muted-foreground text-xs">
                                        {token.type === 'oauth' ? 'Signed-in app' : 'Access token'}
                                        {token.created_at && ` · created ${dateFormat.format(new Date(token.created_at))}`}
                                        {token.expires_at && ` · expires ${dateFormat.format(new Date(token.expires_at))}`}
                                    </div>
                                </div>
                                <Button variant="outline" size="sm" onClick={() => revoke(token)}>
                                    Revoke
                                </Button>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </div>
    );
}
