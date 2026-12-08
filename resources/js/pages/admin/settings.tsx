import { PageBody, PageHeader, Panel, timeAgo } from '@/components/admin/page';
import InputError from '@/components/input-error';
import { CopyField, McpConnect } from '@/components/kb/mcp-connect';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { type McpToken, type SharedData } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Bot, Trash2, UserPlus } from 'lucide-react';
import { type FormEvent } from 'react';

interface Props {
    admins: { id: number; name: string; email: string; last_login_at?: string | null }[];
    mcp: { admin_url: string; client_url: string; tokens: McpToken[] };
}

const TOOLS = [
    ['get-authoring-guide', 'Formatting reference for hints, tabs, steppers and code'],
    ['list-organisations', 'Clients and the collections they can see'],
    ['list-collections / create-collection / update-collection', 'Manage sidebar sections and who sees them'],
    ['list-guides / search-guides / get-guide', 'Find and read guides, drafts included'],
    ['create-guide / update-guide', 'Write and edit guides (saved as drafts unless told to publish)'],
    ['delete-guide', 'Remove a guide'],
];

export default function AdminSettings({ admins, mcp }: Props) {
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
        <AppLayout breadcrumbs={[{ title: 'Settings & MCP', href: '/admin/settings' }]}>
            <Head title="Settings" />
            <PageBody className="max-w-4xl">
                <PageHeader title="Settings & MCP" />

                <div className="space-y-6">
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
                            serverName="KB Admin"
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

                    <Panel title="Admins" description="Admins sign in with an email code and can manage everything here.">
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
                </div>
            </PageBody>
        </AppLayout>
    );
}
