import { PageBody, PageHeader, Panel, timeAgo } from '@/components/admin/page';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Bot, Eye, Trash2, UserPlus } from 'lucide-react';
import { type FormEvent } from 'react';

interface Contact {
    id: number;
    name: string;
    email: string;
    mcp_enabled: boolean;
    last_login_at?: string | null;
}

interface Props {
    organisation: {
        id: number;
        name: string;
        slug: string;
        logo_url?: string | null;
        accent_color?: string | null;
        welcome_message?: string | null;
        mcp_allowed: boolean;
        collection_ids: number[];
    } | null;
    contacts?: Contact[];
    collections: { id: number; title: string }[];
}

function Contacts({ organisationId, contacts }: { organisationId: number; contacts: Contact[] }) {
    const form = useForm({ name: '', email: '' });

    const add = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('admin.organisations.contacts.store', organisationId), { preserveScroll: true, onSuccess: () => form.reset() });
    };

    const remove = (contact: Contact) => {
        if (window.confirm(`Remove ${contact.name}? They will no longer be able to sign in.`)) {
            router.delete(route('admin.organisations.contacts.destroy', [organisationId, contact.id]), { preserveScroll: true });
        }
    };

    const toggleMcp = (contact: Contact, enabled: boolean) => {
        router.put(
            route('admin.organisations.contacts.update', [organisationId, contact.id]),
            { name: contact.name, email: contact.email, mcp_enabled: enabled },
            { preserveScroll: true },
        );
    };

    return (
        <Panel title="Contacts" description="People who can sign in with their email address. They'll be sent a login code each time.">
            {contacts.length > 0 && (
                <ul className="mb-5 divide-y rounded-lg border">
                    {contacts.map((contact) => (
                        <li key={contact.id} className="flex flex-wrap items-center gap-3 px-4 py-3 text-sm">
                            <div className="min-w-0 flex-1">
                                <div className="font-medium">{contact.name}</div>
                                <div className="text-muted-foreground text-xs">
                                    {contact.email} · last sign-in {timeAgo(contact.last_login_at)}
                                </div>
                            </div>
                            <label
                                className="text-muted-foreground flex items-center gap-2 text-xs"
                                title="Contacts switch this on themselves under Settings"
                            >
                                <Bot className="size-3.5" /> MCP
                                <Switch checked={contact.mcp_enabled} onCheckedChange={(v) => toggleMcp(contact, v)} />
                            </label>
                            <Button
                                variant="ghost"
                                size="icon"
                                className="size-8"
                                onClick={() => remove(contact)}
                                aria-label={`Remove ${contact.name}`}
                            >
                                <Trash2 className="size-4" />
                            </Button>
                        </li>
                    ))}
                </ul>
            )}

            <form onSubmit={add} className="grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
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
                    <UserPlus /> Add contact
                </Button>
            </form>
        </Panel>
    );
}

export default function OrganisationForm({ organisation, contacts = [], collections }: Props) {
    const editing = organisation !== null;
    const form = useForm({
        name: organisation?.name ?? '',
        slug: organisation?.slug ?? '',
        logo_url: organisation?.logo_url ?? '',
        accent_color: organisation?.accent_color ?? '#346ddb',
        welcome_message: organisation?.welcome_message ?? '',
        mcp_allowed: organisation?.mcp_allowed ?? true,
        collection_ids: organisation?.collection_ids ?? ([] as number[]),
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (editing) {
            form.put(route('admin.organisations.update', organisation.id), { preserveScroll: true });
        } else {
            form.post(route('admin.organisations.store'));
        }
    };

    const destroy = () => {
        if (organisation && window.confirm(`Delete ${organisation.name} and all of its contacts? Collections are kept.`)) {
            router.delete(route('admin.organisations.destroy', organisation.id));
        }
    };

    const toggleCollection = (id: number, checked: boolean) =>
        form.setData('collection_ids', checked ? [...form.data.collection_ids, id] : form.data.collection_ids.filter((c) => c !== id));

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Organisations', href: '/admin/organisations' },
                { title: editing ? organisation.name : 'New', href: '#' },
            ]}
        >
            <Head title={editing ? organisation.name : 'New organisation'} />
            <PageBody className="max-w-4xl">
                <PageHeader
                    title={editing ? organisation.name : 'New organisation'}
                    actions={
                        editing && (
                            <>
                                <Button variant="outline" onClick={() => router.post(route('admin.view-as'), { organisation_id: organisation.id })}>
                                    <Eye /> Preview
                                </Button>
                                <Button variant="ghost" onClick={destroy} className="text-destructive">
                                    <Trash2 /> Delete
                                </Button>
                            </>
                        )
                    }
                />

                <div className="space-y-6">
                    <form onSubmit={submit}>
                        <Panel title="Details">
                            <div className="grid gap-5 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="name">Name</Label>
                                    <Input id="name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} required />
                                    <InputError message={form.errors.name} />
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="slug">Slug</Label>
                                    <Input
                                        id="slug"
                                        value={form.data.slug}
                                        onChange={(e) => form.setData('slug', e.target.value)}
                                        placeholder="Generated from the name"
                                    />
                                    <InputError message={form.errors.slug} />
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="logo_url">Logo URL</Label>
                                    <Input
                                        id="logo_url"
                                        type="url"
                                        value={form.data.logo_url}
                                        onChange={(e) => form.setData('logo_url', e.target.value)}
                                        placeholder="https://…"
                                    />
                                    <InputError message={form.errors.logo_url} />
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="accent_color">Accent colour</Label>
                                    <div className="flex gap-2">
                                        <input
                                            type="color"
                                            aria-label="Pick accent colour"
                                            value={form.data.accent_color || '#346ddb'}
                                            onChange={(e) => form.setData('accent_color', e.target.value)}
                                            className="h-10 w-12 cursor-pointer rounded-md border bg-transparent p-1"
                                        />
                                        <Input
                                            id="accent_color"
                                            value={form.data.accent_color}
                                            onChange={(e) => form.setData('accent_color', e.target.value)}
                                        />
                                    </div>
                                    <InputError message={form.errors.accent_color} />
                                </div>
                                <div className="space-y-1.5 sm:col-span-2">
                                    <Label htmlFor="welcome_message">Welcome message</Label>
                                    <Textarea
                                        id="welcome_message"
                                        rows={2}
                                        value={form.data.welcome_message}
                                        onChange={(e) => form.setData('welcome_message', e.target.value)}
                                        placeholder="Shown on their knowledge base home page"
                                    />
                                </div>
                                <label className="flex items-center justify-between gap-4 rounded-lg border p-4 sm:col-span-2">
                                    <span>
                                        <span className="block text-sm font-medium">Allow MCP access</span>
                                        <span className="text-muted-foreground block text-sm">
                                            Contacts can switch on AI access to their guides in their settings.
                                        </span>
                                    </span>
                                    <Switch checked={form.data.mcp_allowed} onCheckedChange={(v) => form.setData('mcp_allowed', v)} />
                                </label>
                            </div>

                            <div className="mt-6">
                                <Label>Collections they can see</Label>
                                {collections.length === 0 ? (
                                    <p className="text-muted-foreground mt-2 text-sm">
                                        No collections yet.{' '}
                                        <Link href={route('admin.collections.create')} className="underline">
                                            Create one
                                        </Link>
                                        .
                                    </p>
                                ) : (
                                    <div className="mt-2 grid gap-2 sm:grid-cols-2">
                                        {collections.map((collection) => (
                                            <label
                                                key={collection.id}
                                                className="hover:bg-muted/50 flex items-center gap-3 rounded-lg border px-3 py-2.5 text-sm"
                                            >
                                                <Checkbox
                                                    checked={form.data.collection_ids.includes(collection.id)}
                                                    onCheckedChange={(v) => toggleCollection(collection.id, v === true)}
                                                />
                                                {collection.title}
                                            </label>
                                        ))}
                                    </div>
                                )}
                            </div>

                            <div className="mt-6 flex justify-end">
                                <Button type="submit" disabled={form.processing}>
                                    {editing ? 'Save changes' : 'Create organisation'}
                                </Button>
                            </div>
                        </Panel>
                    </form>

                    {editing && <Contacts organisationId={organisation.id} contacts={contacts} />}
                </div>
            </PageBody>
        </AppLayout>
    );
}
