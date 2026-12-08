import AppearanceTabs from '@/components/appearance-tabs';
import InputError from '@/components/input-error';
import { McpConnect } from '@/components/kb/mcp-connect';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import PortalLayout from '@/layouts/portal-layout';
import { type McpToken, type SharedData } from '@/types';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, Bot } from 'lucide-react';
import { type FormEvent, type ReactNode } from 'react';

interface Props {
    mcp: {
        enabled: boolean;
        allowed: boolean;
        has_organisation: boolean;
        url: string;
        tokens: McpToken[];
    };
}

function Section({ title, description, children }: { title: string; description?: ReactNode; children: ReactNode }) {
    return (
        <section className="grid gap-6 border-b py-10 last:border-0 md:grid-cols-[16rem_1fr]">
            <div>
                <h2 className="font-semibold">{title}</h2>
                {description && <p className="text-muted-foreground mt-1 text-sm">{description}</p>}
            </div>
            <div className="min-w-0">{children}</div>
        </section>
    );
}

export default function Settings({ mcp }: Props) {
    const { auth, brand } = usePage<SharedData>().props;
    const profile = useForm({ name: auth.user.name });

    const saveProfile = (event: FormEvent) => {
        event.preventDefault();
        profile.patch(route('settings.profile'), { preserveScroll: true });
    };

    const toggleMcp = (enabled: boolean) => {
        if (!enabled && !window.confirm('Turn off MCP access? Any connected AI apps and tokens will be disconnected.')) {
            return;
        }

        router.put(route('settings.mcp'), { enabled }, { preserveScroll: true });
    };

    return (
        <PortalLayout bare>
            <Head title="Settings" />

            <main className="mx-auto max-w-4xl px-6 py-10">
                <Link href="/" className="text-muted-foreground hover:text-foreground mb-6 inline-flex items-center gap-1.5 text-sm">
                    <ArrowLeft className="size-4" /> Back to guides
                </Link>
                <h1 className="text-3xl font-bold tracking-tight">Settings</h1>

                <Section title="Profile" description="Your sign-in email is managed by us. Get in touch if it needs to change.">
                    <form onSubmit={saveProfile} className="max-w-md space-y-4">
                        <div className="space-y-1.5">
                            <Label htmlFor="name">Name</Label>
                            <Input id="name" value={profile.data.name} onChange={(e) => profile.setData('name', e.target.value)} required />
                            <InputError message={profile.errors.name} />
                        </div>
                        <div className="space-y-1.5">
                            <Label>Email</Label>
                            <Input value={auth.user.email} disabled />
                        </div>
                        <Button type="submit" disabled={profile.processing || !profile.isDirty}>
                            Save
                        </Button>
                    </form>
                </Section>

                <Section title="Appearance">
                    <AppearanceTabs />
                </Section>

                <Section
                    title="AI & MCP"
                    description={
                        <>
                            Let AI assistants like Claude read your knowledge base through the{' '}
                            <a href="https://modelcontextprotocol.io" target="_blank" rel="noreferrer" className="underline underline-offset-2">
                                Model Context Protocol
                            </a>
                            . They can search and read your guides, but never change them.
                        </>
                    }
                >
                    {!mcp.has_organisation ? (
                        <p className="text-muted-foreground text-sm">MCP access is available once your account is linked to an organisation.</p>
                    ) : !mcp.allowed ? (
                        <p className="text-muted-foreground text-sm">
                            MCP access isn't available for your organisation. Get in touch if you'd like it turned on.
                        </p>
                    ) : (
                        <div className="space-y-8">
                            <label className="flex cursor-pointer items-start gap-4 rounded-lg border p-4">
                                <span className="bg-kb-soft text-kb grid size-9 shrink-0 place-items-center rounded-lg">
                                    <Bot className="size-5" />
                                </span>
                                <span className="flex-1">
                                    <span className="block font-medium">Enable MCP access</span>
                                    <span className="text-muted-foreground block text-sm">
                                        {mcp.enabled ? 'AI apps can connect to your knowledge base.' : 'Turn on to connect AI apps to your guides.'}
                                    </span>
                                </span>
                                <Switch checked={mcp.enabled} onCheckedChange={toggleMcp} aria-label="Enable MCP access" />
                            </label>

                            {mcp.enabled && (
                                <McpConnect
                                    serverUrl={mcp.url}
                                    serverName={brand.mcp_name}
                                    cliName="aic-knowledge-base"
                                    tokens={mcp.tokens}
                                    createTokenUrl={route('settings.tokens.store')}
                                    revokeTokenUrl={(id) => route('settings.tokens.destroy', id)}
                                />
                            )}
                        </div>
                    )}
                </Section>
            </main>
        </PortalLayout>
    );
}
