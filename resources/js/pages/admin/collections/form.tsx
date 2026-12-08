import { PageBody, PageHeader, Panel, StatusBadge } from '@/components/admin/page';
import InputError from '@/components/input-error';
import { KbIcon } from '@/components/kb/kb-icon';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { type FormEvent } from 'react';

interface GuideRow {
    id: number;
    parent_id: number | null;
    title: string;
    slug: string;
    status: string;
    position: number;
}

interface Props {
    collection: {
        id: number;
        title: string;
        slug: string;
        description?: string | null;
        icon?: string | null;
        position: number;
        organisation_ids: number[];
    } | null;
    guides?: GuideRow[];
    organisations: { id: number; name: string }[];
}

function GuideTree({ guides, parentId = null, depth = 0 }: { guides: GuideRow[]; parentId?: number | null; depth?: number }) {
    const ids = new Set(guides.map((g) => g.id));
    const level = guides.filter((g) => (parentId === null ? g.parent_id === null || !ids.has(g.parent_id) : g.parent_id === parentId));

    return (
        <>
            {level.map((guide) => (
                <div key={guide.id}>
                    <Link
                        href={route('admin.guides.edit', guide.id)}
                        className="hover:bg-muted/50 flex items-center gap-3 border-b px-4 py-2.5 text-sm last:border-0"
                        style={{ paddingLeft: `${1 + depth * 1.5}rem` }}
                    >
                        <span className="flex-1 truncate font-medium">{guide.title}</span>
                        <StatusBadge status={guide.status} />
                    </Link>
                    <GuideTree guides={guides} parentId={guide.id} depth={depth + 1} />
                </div>
            ))}
        </>
    );
}

export default function CollectionForm({ collection, guides = [], organisations }: Props) {
    const editing = collection !== null;
    const form = useForm({
        title: collection?.title ?? '',
        slug: collection?.slug ?? '',
        description: collection?.description ?? '',
        icon: collection?.icon ?? '',
        organisation_ids: collection?.organisation_ids ?? ([] as number[]),
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (editing) {
            form.put(route('admin.collections.update', collection.id), { preserveScroll: true });
        } else {
            form.post(route('admin.collections.store'));
        }
    };

    const destroy = () => {
        if (collection && window.confirm(`Delete "${collection.title}" and all ${guides.length} guides in it? This can't be undone.`)) {
            router.delete(route('admin.collections.destroy', collection.id));
        }
    };

    const toggleOrg = (id: number, checked: boolean) =>
        form.setData('organisation_ids', checked ? [...form.data.organisation_ids, id] : form.data.organisation_ids.filter((o) => o !== id));

    const allSelected = organisations.length > 0 && form.data.organisation_ids.length === organisations.length;

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Collections', href: '/admin/collections' },
                { title: editing ? collection.title : 'New', href: '#' },
            ]}
        >
            <Head title={editing ? collection.title : 'New collection'} />
            <PageBody className="max-w-4xl">
                <PageHeader
                    title={editing ? collection.title : 'New collection'}
                    actions={
                        editing && (
                            <Button variant="ghost" onClick={destroy} className="text-destructive">
                                <Trash2 /> Delete
                            </Button>
                        )
                    }
                />

                <div className="space-y-6">
                    <form onSubmit={submit}>
                        <Panel title="Details">
                            <div className="grid gap-5 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="title">Title</Label>
                                    <Input id="title" value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} required />
                                    <InputError message={form.errors.title} />
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="slug">Slug</Label>
                                    <Input
                                        id="slug"
                                        value={form.data.slug}
                                        onChange={(e) => form.setData('slug', e.target.value)}
                                        placeholder="Generated from the title"
                                    />
                                    <InputError message={form.errors.slug} />
                                </div>
                                <div className="space-y-1.5 sm:col-span-2">
                                    <Label htmlFor="description">Description</Label>
                                    <Textarea
                                        id="description"
                                        rows={2}
                                        value={form.data.description}
                                        onChange={(e) => form.setData('description', e.target.value)}
                                        placeholder="Shown on the knowledge base home page"
                                    />
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="icon">Icon</Label>
                                    <div className="flex items-center gap-2">
                                        <span className="bg-muted grid size-10 shrink-0 place-items-center rounded-md border">
                                            <KbIcon name={form.data.icon} className="size-4" />
                                        </span>
                                        <Input
                                            id="icon"
                                            value={form.data.icon}
                                            onChange={(e) => form.setData('icon', e.target.value)}
                                            placeholder="e.g. mail, globe, shield"
                                        />
                                    </div>
                                    <p className="text-muted-foreground text-xs">
                                        Any{' '}
                                        <a href="https://lucide.dev/icons" target="_blank" rel="noreferrer" className="underline">
                                            Lucide icon
                                        </a>{' '}
                                        name.
                                    </p>
                                </div>
                            </div>

                            <div className="mt-6">
                                <div className="flex items-center justify-between">
                                    <Label>Visible to</Label>
                                    {organisations.length > 1 && (
                                        <button
                                            type="button"
                                            className="text-muted-foreground hover:text-foreground text-xs underline"
                                            onClick={() => form.setData('organisation_ids', allSelected ? [] : organisations.map((o) => o.id))}
                                        >
                                            {allSelected ? 'Clear all' : 'Select all'}
                                        </button>
                                    )}
                                </div>
                                {organisations.length === 0 ? (
                                    <p className="text-muted-foreground mt-2 text-sm">
                                        No organisations yet.{' '}
                                        <Link href={route('admin.organisations.create')} className="underline">
                                            Add one
                                        </Link>
                                        .
                                    </p>
                                ) : (
                                    <div className="mt-2 grid gap-2 sm:grid-cols-2">
                                        {organisations.map((org) => (
                                            <label
                                                key={org.id}
                                                className="hover:bg-muted/50 flex items-center gap-3 rounded-lg border px-3 py-2.5 text-sm"
                                            >
                                                <Checkbox
                                                    checked={form.data.organisation_ids.includes(org.id)}
                                                    onCheckedChange={(v) => toggleOrg(org.id, v === true)}
                                                />
                                                {org.name}
                                            </label>
                                        ))}
                                    </div>
                                )}
                            </div>

                            <div className="mt-6 flex justify-end">
                                <Button type="submit" disabled={form.processing}>
                                    {editing ? 'Save changes' : 'Create collection'}
                                </Button>
                            </div>
                        </Panel>
                    </form>

                    {editing && (
                        <Panel
                            title="Guides"
                            actions={
                                <Button size="sm" variant="outline" asChild>
                                    <Link href={route('admin.guides.create', { collection: collection.id })}>
                                        <Plus /> New guide
                                    </Link>
                                </Button>
                            }
                            className="[&>div:last-child]:p-0"
                        >
                            {guides.length === 0 ? (
                                <p className="text-muted-foreground p-5 text-sm">No guides in this collection yet.</p>
                            ) : (
                                <GuideTree guides={guides} />
                            )}
                        </Panel>
                    )}
                </div>
            </PageBody>
        </AppLayout>
    );
}
