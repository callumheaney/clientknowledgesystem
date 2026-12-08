import { PageBody, PageHeader, Panel, timeAgo } from '@/components/admin/page';
import InputError from '@/components/input-error';
import { CopyField, McpConnect } from '@/components/kb/mcp-connect';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { type McpToken, type SharedData } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { AlertTriangle, Bot, CheckCircle2, CircleDashed, KeyRound, Mail, Send, Trash2, UserPlus, Users } from 'lucide-react';
import { type FormEvent, useState } from 'react';

interface MailSettings {
    postmark_enabled: boolean;
    has_token: boolean;
    token_hint: string | null;
    postmark_stream: string;
    from_address: string | null;
    from_name: string | null;
    active_mailer: string;
    env_from_address: string;
    env_from_name: string;
}

interface Props {
    admins: { id: number; name: string; email: string; last_login_at?: string | null }[];
    mcp: { admin_url: string; client_url: string; tokens: McpToken[]; keys: { ok: boolean; source: string; message: string } };
    mail: MailSettings;
    hasPassword: boolean;
}

const TOOLS = [
    ['get-authoring-guide', 'Formatting reference for hints, tabs, steppers and code'],
    ['list-organisations / get-organisation', 'Clients, their contacts and the collections they can see'],
    ['create-organisation / update-organisation', 'Set up a client (branding, collections, contacts) or change it'],
    ['add-contact / remove-contact', 'Add or remove the people who can sign in'],
    ['list-collections / create-collection / update-collection', 'Manage sidebar sections and who sees them'],
    ['delete-collection', 'Remove a collection (refuses if it has guides unless told to delete them)'],
    ['list-guides / search-guides / get-guide', 'Find and read guides, drafts included'],
    ['create-guide / update-guide', 'Write and edit guides (saved as drafts unless told to publish)'],
    ['delete-guide', 'Remove a guide'],
];

const TABS = ['email', 'admins', 'password', 'mcp'] as const;
type Tab = (typeof TABS)[number];

function EmailSettings({ mail }: { mail: MailSettings }) {
    const { auth } = usePage<SharedData>().props;
    const form = useForm({
        postmark_enabled: mail.postmark_enabled,
        postmark_token: '',
        postmark_stream: mail.postmark_stream || 'outbound',
        from_address: mail.from_address ?? '',
        from_name: mail.from_name ?? '',
        remove_token: false as boolean,
    });
    const test = useForm({ to: auth.user.email });

    const save = (event: FormEvent) => {
        event.preventDefault();
        form.put(route('admin.settings.mail.update'), {
            preserveScroll: true,
            onSuccess: () => {
                // The saved values are the new baseline, so the form is no longer "dirty".
                const saved = { ...form.data, postmark_token: '', remove_token: false };
                form.setData(saved);
                form.setDefaults(saved);
            },
        });
    };

    const sendTest = (event: FormEvent) => {
        event.preventDefault();
        test.post(route('admin.settings.mail.test'), { preserveScroll: true });
    };

    const usingPostmark = mail.active_mailer === 'postmark';

    return (
        <div className="space-y-6">
            <div
                className={cn(
                    'flex items-start gap-3 rounded-xl border p-4 text-sm',
                    usingPostmark ? 'border-green-200 bg-green-50 dark:border-green-900 dark:bg-green-950/40' : 'bg-muted/40',
                )}
            >
                {usingPostmark ? (
                    <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-green-600" />
                ) : (
                    <CircleDashed className="text-muted-foreground mt-0.5 size-4 shrink-0" />
                )}
                <div>
                    {usingPostmark ? (
                        <>
                            <span className="font-medium">Emails are sent through Postmark</span> (SMTP, smtp.postmarkapp.com:587) from{' '}
                            {mail.from_address}.
                        </>
                    ) : (
                        <>
                            <span className="font-medium">Postmark is off.</span> Emails use the server's default mailer (
                            <code className="text-xs">{mail.active_mailer}</code>
                            {mail.active_mailer === 'log' && ', which only writes them to the log file and sends nothing'}) from{' '}
                            {mail.env_from_address || 'the .env address'}.
                        </>
                    )}
                </div>
            </div>

            <form onSubmit={save}>
                <Panel
                    title={
                        <span className="flex items-center gap-2">
                            <Mail className="size-4" /> Postmark
                        </span>
                    }
                    description="Send login codes and other emails through Postmark's SMTP server."
                >
                    <div className="space-y-5">
                        <label className="flex items-center justify-between gap-4 rounded-lg border p-4">
                            <span>
                                <span className="block text-sm font-medium">Use Postmark for outgoing email</span>
                                <span className="text-muted-foreground block text-sm">When off, the MAIL_* settings in .env are used.</span>
                            </span>
                            <Switch checked={form.data.postmark_enabled} onCheckedChange={(v) => form.setData('postmark_enabled', v)} />
                        </label>

                        <div className="grid gap-5 sm:grid-cols-2">
                            <div className="space-y-1.5 sm:col-span-2">
                                <Label htmlFor="postmark_token">Server API token</Label>
                                <Input
                                    id="postmark_token"
                                    type="password"
                                    autoComplete="off"
                                    value={form.data.postmark_token}
                                    onChange={(e) => form.setData('postmark_token', e.target.value)}
                                    placeholder={
                                        mail.has_token
                                            ? `Saved (${mail.token_hint}). Leave blank to keep it.`
                                            : 'xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx'
                                    }
                                />
                                <p className="text-muted-foreground text-xs">
                                    In Postmark, open your server, then <strong>API Tokens</strong>. It's used as both the SMTP username and password,
                                    and stored encrypted.
                                    {mail.has_token && (
                                        <>
                                            {' '}
                                            <button
                                                type="button"
                                                className="text-destructive underline"
                                                onClick={() => form.setData((data) => ({ ...data, remove_token: true, postmark_enabled: false }))}
                                            >
                                                {form.data.remove_token ? 'Will be removed when you save' : 'Remove saved token'}
                                            </button>
                                        </>
                                    )}
                                </p>
                                <InputError message={form.errors.postmark_token} />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="from_address">From email</Label>
                                <Input
                                    id="from_address"
                                    type="email"
                                    value={form.data.from_address}
                                    onChange={(e) => form.setData('from_address', e.target.value)}
                                    placeholder={mail.env_from_address || 'support@aictechnologies.com.au'}
                                />
                                <p className="text-muted-foreground text-xs">Must match a verified sender signature or domain in Postmark.</p>
                                <InputError message={form.errors.from_address} />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="from_name">From name</Label>
                                <Input
                                    id="from_name"
                                    value={form.data.from_name}
                                    onChange={(e) => form.setData('from_name', e.target.value)}
                                    placeholder={mail.env_from_name || 'AIC Technologies'}
                                />
                                <InputError message={form.errors.from_name} />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="postmark_stream">Message stream</Label>
                                <Input
                                    id="postmark_stream"
                                    value={form.data.postmark_stream}
                                    onChange={(e) => form.setData('postmark_stream', e.target.value)}
                                    placeholder="outbound"
                                />
                                <p className="text-muted-foreground text-xs">"outbound" is Postmark's default transactional stream.</p>
                                <InputError message={form.errors.postmark_stream} />
                            </div>
                        </div>

                        <div className="flex justify-end">
                            <Button type="submit" disabled={form.processing}>
                                Save email settings
                            </Button>
                        </div>
                    </div>
                </Panel>
            </form>

            <form onSubmit={sendTest}>
                <Panel title="Send a test email" description="Uses the saved settings above. Save first if you've made changes.">
                    <div className="flex flex-wrap items-start gap-2">
                        <div className="min-w-56 flex-1">
                            <Input
                                type="email"
                                value={test.data.to}
                                onChange={(e) => test.setData('to', e.target.value)}
                                required
                                aria-label="Send test to"
                            />
                            <InputError message={test.errors.to} className="mt-1.5" />
                        </div>
                        <Button type="submit" variant="outline" disabled={test.processing || form.isDirty}>
                            <Send /> {test.processing ? 'Sending…' : 'Send test'}
                        </Button>
                    </div>
                    {form.isDirty && <p className="text-muted-foreground mt-2 text-xs">Save your changes before sending a test.</p>}
                </Panel>
            </form>
        </div>
    );
}

function Admins({ admins }: { admins: Props['admins'] }) {
    const { auth } = usePage<SharedData>().props;
    const form = useForm({ name: '', email: '' });

    const addAdmin = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('admin.settings.admins.store'), { preserveScroll: true, onSuccess: () => form.reset() });
    };

    const removeAdmin = (admin: Props['admins'][number]) => {
        if (window.confirm(`Remove admin access for ${admin.name}?`)) {
            router.delete(route('admin.settings.admins.destroy', admin.id), { preserveScroll: true });
        }
    };

    return (
        <Panel
            title="Admins"
            description={
                <>
                    Admins sign in with an emailed code, or a password if they have one. You can also create admins on the server with{' '}
                    <code className="text-xs">php artisan kb:admin</code>.
                </>
            }
        >
            <ul className="mb-5 divide-y rounded-lg border">
                {admins.map((admin) => (
                    <li key={admin.id} className="flex items-center gap-3 px-4 py-3 text-sm">
                        <div className="min-w-0 flex-1">
                            <div className="font-medium">
                                {admin.name}
                                {admin.id === auth.user.id && <span className="text-muted-foreground font-normal"> (you)</span>}
                            </div>
                            <div className="text-muted-foreground text-xs">
                                {admin.email} · last sign-in {timeAgo(admin.last_login_at)}
                            </div>
                        </div>
                        {admin.id !== auth.user.id && (
                            <Button
                                variant="ghost"
                                size="icon"
                                className="size-8"
                                onClick={() => removeAdmin(admin)}
                                aria-label={`Remove ${admin.name}`}
                            >
                                <Trash2 className="size-4" />
                            </Button>
                        )}
                    </li>
                ))}
            </ul>
            <form onSubmit={addAdmin} className="grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
                <div>
                    <Input placeholder="Name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} required />
                    <InputError message={form.errors.name} className="mt-1" />
                </div>
                <div>
                    <Input
                        type="email"
                        placeholder="Email"
                        value={form.data.email}
                        onChange={(e) => form.setData('email', e.target.value)}
                        required
                    />
                    <InputError message={form.errors.email} className="mt-1" />
                </div>
                <Button type="submit" variant="outline" disabled={form.processing}>
                    <UserPlus /> Add admin
                </Button>
            </form>
        </Panel>
    );
}

function Password({ hasPassword }: { hasPassword: boolean }) {
    const form = useForm({ current_password: '', password: '', password_confirmation: '' });

    const save = (event: FormEvent) => {
        event.preventDefault();
        form.put(route('admin.settings.password.update'), { preserveScroll: true, onSuccess: () => form.reset() });
    };

    const remove = () => {
        if (!form.data.current_password) {
            form.setError('current_password', 'Enter your current password to remove it.');
            return;
        }
        if (window.confirm('Remove your password? You will sign in with emailed codes only.')) {
            form.delete(route('admin.settings.password.destroy'), { preserveScroll: true, onSuccess: () => form.reset() });
        }
    };

    return (
        <Panel
            title={
                <span className="flex items-center gap-2">
                    <KeyRound className="size-4" /> Your password
                </span>
            }
            description="Optional. A password lets you sign in when email isn't working. Emailed codes keep working either way."
        >
            <form onSubmit={save} className="max-w-md space-y-4">
                {hasPassword && (
                    <div className="space-y-1.5">
                        <Label htmlFor="current_password">Current password</Label>
                        <Input
                            id="current_password"
                            type="password"
                            autoComplete="current-password"
                            value={form.data.current_password}
                            onChange={(e) => form.setData('current_password', e.target.value)}
                        />
                        <InputError message={form.errors.current_password} />
                    </div>
                )}
                <div className="space-y-1.5">
                    <Label htmlFor="new_password">{hasPassword ? 'New password' : 'Password'}</Label>
                    <Input
                        id="new_password"
                        type="password"
                        autoComplete="new-password"
                        value={form.data.password}
                        onChange={(e) => form.setData('password', e.target.value)}
                        required
                    />
                    <p className="text-muted-foreground text-xs">At least 12 characters.</p>
                    <InputError message={form.errors.password} />
                </div>
                <div className="space-y-1.5">
                    <Label htmlFor="password_confirmation">Confirm password</Label>
                    <Input
                        id="password_confirmation"
                        type="password"
                        autoComplete="new-password"
                        value={form.data.password_confirmation}
                        onChange={(e) => form.setData('password_confirmation', e.target.value)}
                        required
                    />
                </div>
                <div className="flex flex-wrap gap-2">
                    <Button type="submit" disabled={form.processing}>
                        {hasPassword ? 'Change password' : 'Set password'}
                    </Button>
                    {hasPassword && (
                        <Button type="button" variant="ghost" className="text-destructive" onClick={remove} disabled={form.processing}>
                            Remove password
                        </Button>
                    )}
                </div>
            </form>
        </Panel>
    );
}

function KeysWarning({ message }: { message: string }) {
    const parts = message.split('`');

    return (
        <div className="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm dark:border-red-900 dark:bg-red-950/40">
            <AlertTriangle className="mt-0.5 size-4 shrink-0 text-red-600" />
            <div className="space-y-2">
                <p className="font-medium">AI apps can't sign in (they get an error when connecting)</p>
                <p>
                    {parts.map((part, i) =>
                        i % 2 === 1 ? (
                            <code key={i} className="text-xs">
                                {part}
                            </code>
                        ) : (
                            part
                        ),
                    )}
                </p>
                <p className="text-muted-foreground">
                    On Laravel Cloud, run <code className="text-xs">php artisan kb:passport-keys --generate</code> in the Commands tab, add the two
                    lines it prints to the environment variables, then redeploy. <code className="text-xs">php artisan kb:passport-keys</code> checks
                    them.
                </p>
            </div>
        </div>
    );
}

function Mcp({ mcp }: { mcp: Props['mcp'] }) {
    const { brand } = usePage<SharedData>().props;
    return (
        <div className="space-y-6">
            {!mcp.keys.ok && <KeysWarning message={mcp.keys.message} />}

            <Panel
                title={
                    <span className="flex items-center gap-2">
                        <Bot className="size-4 text-violet-500" /> Admin MCP server
                    </span>
                }
                description="Connect Claude (or another AI app) to write and update guides for you. Everything it changes is saved in each guide's history."
            >
                <McpConnect
                    serverUrl={mcp.admin_url}
                    serverName={`${brand.mcp_name} (Admin)`}
                    cliName="aic-kb-admin"
                    tokens={mcp.tokens}
                    createTokenUrl={route('admin.settings.tokens.store')}
                    revokeTokenUrl={(id) => route('admin.settings.tokens.destroy', id)}
                    oauthNote="You'll be asked to sign in here with your admin email code and approve access."
                />

                <div className="mt-8">
                    <h3 className="mb-2 text-sm font-semibold">Tools it provides</h3>
                    <ul className="divide-y rounded-lg border text-sm">
                        {TOOLS.map(([name, description]) => (
                            <li key={name} className="flex flex-col gap-0.5 px-4 py-2.5 sm:flex-row sm:gap-4">
                                <code className="shrink-0 font-mono text-xs sm:w-72">{name}</code>
                                <span className="text-muted-foreground">{description}</span>
                            </li>
                        ))}
                    </ul>
                </div>
            </Panel>

            <Panel
                title="Client MCP server"
                description="The read-only server clients connect to. Each contact turns it on under Settings in the knowledge base."
            >
                <CopyField label="Client server URL" value={mcp.client_url} />
            </Panel>
        </div>
    );
}

export default function AdminSettings({ admins, mcp, mail, hasPassword }: Props) {
    const [tab, setTab] = useState<Tab>(() => {
        const hash = typeof window !== 'undefined' ? window.location.hash.slice(1) : '';
        return (TABS as readonly string[]).includes(hash) ? (hash as Tab) : 'email';
    });

    const changeTab = (value: string) => {
        setTab(value as Tab);
        window.history.replaceState(window.history.state, '', `#${value}`);
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'Settings & MCP', href: '/admin/settings' }]}>
            <Head title="Settings" />
            <PageBody className="max-w-4xl">
                <PageHeader title="Settings & MCP" />

                <Tabs value={tab} onValueChange={changeTab} className="gap-6">
                    <TabsList className="w-full sm:w-fit">
                        <TabsTrigger value="email">
                            <Mail /> Email
                        </TabsTrigger>
                        <TabsTrigger value="admins">
                            <Users /> Admins
                        </TabsTrigger>
                        <TabsTrigger value="password">
                            <KeyRound /> Your password
                        </TabsTrigger>
                        <TabsTrigger value="mcp">
                            <Bot /> MCP
                            {!mcp.keys.ok && <AlertTriangle className="text-red-600" aria-label="Needs attention" />}
                        </TabsTrigger>
                    </TabsList>

                    <TabsContent value="email">
                        <EmailSettings mail={mail} />
                    </TabsContent>
                    <TabsContent value="admins">
                        <Admins admins={admins} />
                    </TabsContent>
                    <TabsContent value="password">
                        <Password hasPassword={hasPassword} />
                    </TabsContent>
                    <TabsContent value="mcp">
                        <Mcp mcp={mcp} />
                    </TabsContent>
                </Tabs>
            </PageBody>
        </AppLayout>
    );
}
