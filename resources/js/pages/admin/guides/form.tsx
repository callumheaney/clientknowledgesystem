import { MarkdownEditor } from '@/components/admin/markdown-editor';
import { Panel, StatusBadge, timeAgo } from '@/components/admin/page';
import InputError from '@/components/input-error';
import { KbIcon } from '@/components/kb/kb-icon';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Switch } from '@/components/ui/switch';
import AppLayout from '@/layouts/app-layout';
import { Head, router, useForm } from '@inertiajs/react';
import { Bot, ExternalLink, History, Loader2, RotateCcw, ThumbsDown, ThumbsUp, Trash2 } from 'lucide-react';
import { type FormEvent, useEffect } from 'react';

interface Revision {
    id: number;
    title: string;
    source: string;
    user?: string | null;
    created_at: string;
}

interface Props {
    guide: {
        id: number;
        collection_id: number;
        parent_id: number | null;
        title: string;
        slug: string;
        description?: string | null;
        icon?: string | null;
        content?: string | null;
        status: 'draft' | 'published';
        position: number;
        published_at?: string | null;
        updated_at: string;
        portal_url?: string | null;
        organisations: string[];
    } | null;
    defaults?: { collection_id?: number | null; parent_id?: number | null };
    revisions?: Revision[];
    feedback?: { helpful: number; unhelpful: number };
    collections: { id: number; title: string }[];
    parents: { id: number; title: string; collection_id: number }[];
}

export default function GuideForm({ guide, defaults, revisions = [], feedback, collections, parents }: Props) {
    const editing = guide !== null;

    const form = useForm({
        title: guide?.title ?? '',
        description: guide?.description ?? '',
        content: guide?.content ?? '',
        collection_id: guide?.collection_id ?? defaults?.collection_id ?? collections[0]?.id ?? '',
        parent_id: (guide?.parent_id ?? defaults?.parent_id ?? '') as number | '',
        status: guide?.status ?? 'draft',
        slug: guide?.slug ?? '',
        icon: guide?.icon ?? '',
        position: guide?.position ?? ('' as number | ''),
    });

    const save = () => {
        const options = { preserveScroll: true };
        form.transform((data) => ({ ...data, parent_id: data.parent_id || null, position: data.position === '' ? null : data.position }));

        if (editing) {
            form.put(route('admin.guides.update', guide.id), options);
        } else {
            form.post(route('admin.guides.store'), options);
        }
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        save();
    };

    // Warn before leaving with unsaved changes.
    useEffect(() => {
        const handler = (e: BeforeUnloadEvent) => {
            if (form.isDirty) e.preventDefault();
        };
        window.addEventListener('beforeunload', handler);
        return () => window.removeEventListener('beforeunload', handler);
    }, [form.isDirty]);

    const destroy = () => {
        if (guide && window.confirm(`Delete "${guide.title}"? Any child guides move up a level.`)) {
            router.delete(route('admin.guides.destroy', guide.id));
        }
    };

    const restore = (revision: Revision) => {
        if (guide && window.confirm(`Restore the version from ${timeAgo(revision.created_at)}? Your current version is kept in the history.`)) {
            router.post(
                route('admin.guides.restore', [guide.id, revision.id]),
                {},
                { preserveScroll: true, onSuccess: () => window.location.reload() },
            );
        }
    };

    const parentOptions = parents.filter((p) => p.collection_id === Number(form.data.collection_id) && p.id !== guide?.id);

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Guides', href: '/admin/guides' },
                { title: editing ? guide.title : 'New guide', href: '#' },
            ]}
            actions={
                <>
                    {form.isDirty && <span className="text-muted-foreground hidden text-xs sm:inline">Unsaved changes</span>}
                    {guide?.portal_url && (
                        <Button variant="ghost" size="sm" asChild>
                            <a href={guide.portal_url} target="_blank" rel="noreferrer">
                                <ExternalLink /> View
                            </a>
                        </Button>
                    )}
                    <Button size="sm" onClick={save} disabled={form.processing}>
                        {form.processing && <Loader2 className="animate-spin" />}
                        {editing ? 'Save' : 'Create guide'}
                    </Button>
                </>
            }
        >
            <Head title={editing ? `Edit: ${guide.title}` : 'New guide'} />

            <form onSubmit={submit} className="grid gap-6 p-4 md:p-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
                <div className="min-w-0 space-y-4">
                    <div>
                        <input
                            value={form.data.title}
                            onChange={(e) => form.setData('title', e.target.value)}
                            placeholder="Guide title"
                            aria-label="Title"
                            required
                            className="placeholder:text-muted-foreground/60 w-full bg-transparent text-3xl font-bold tracking-tight outline-none"
                        />
                        <InputError message={form.errors.title} />
                    </div>
                    <div>
                        <input
                            value={form.data.description}
                            onChange={(e) => form.setData('description', e.target.value)}
                            placeholder="A one-line summary, shown under the title and in search results"
                            aria-label="Description"
                            className="placeholder:text-muted-foreground/60 text-muted-foreground w-full bg-transparent text-lg outline-none"
                        />
                        <InputError message={form.errors.description} />
                    </div>

                    <MarkdownEditor value={form.data.content} onChange={(v) => form.setData('content', v)} onSave={save} />
                    <InputError message={form.errors.content} />
                </div>

                <aside className="space-y-4">
                    <Panel>
                        <div className="space-y-4">
                            <label className="flex items-center justify-between gap-3">
                                <span>
                                    <span className="block text-sm font-medium">Published</span>
                                    <span className="text-muted-foreground block text-xs">
                                        {form.data.status === 'published' ? 'Visible to clients' : 'Only admins can see drafts'}
                                    </span>
                                </span>
                                <Switch
                                    checked={form.data.status === 'published'}
                                    onCheckedChange={(v) => form.setData('status', v ? 'published' : 'draft')}
                                />
                            </label>
                            {editing && (
                                <div className="text-muted-foreground flex items-center justify-between text-xs">
                                    <StatusBadge status={guide.status} />
                                    <span>Saved {timeAgo(guide.updated_at)}</span>
                                </div>
                            )}
                        </div>
                    </Panel>

                    <Panel>
                        <div className="space-y-4">
                            <div className="space-y-1.5">
                                <Label htmlFor="collection_id">Collection</Label>
                                <NativeSelect
                                    id="collection_id"
                                    value={form.data.collection_id}
                                    onChange={(e) => {
                                        form.setData((data) => ({ ...data, collection_id: Number(e.target.value), parent_id: '' }));
                                    }}
                                    required
                                >
                                    {collections.map((c) => (
                                        <option key={c.id} value={c.id}>
                                            {c.title}
                                        </option>
                                    ))}
                                </NativeSelect>
                                <InputError message={form.errors.collection_id} />
                                {guide && guide.organisations.length > 0 && (
                                    <p className="text-muted-foreground text-xs">Visible to {guide.organisations.join(', ')}</p>
                                )}
                                {guide && guide.organisations.length === 0 && (
                                    <p className="text-xs text-amber-600">This collection isn't shared with any organisation yet.</p>
                                )}
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="parent_id">Parent guide</Label>
                                <NativeSelect
                                    id="parent_id"
                                    value={form.data.parent_id}
                                    onChange={(e) => form.setData('parent_id', e.target.value ? Number(e.target.value) : '')}
                                >
                                    <option value="">None (top level)</option>
                                    {parentOptions.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.title}
                                        </option>
                                    ))}
                                </NativeSelect>
                                <InputError message={form.errors.parent_id} />
                            </div>
                            <div className="grid grid-cols-[1fr_5rem] gap-3">
                                <div className="space-y-1.5">
                                    <Label htmlFor="slug">Slug</Label>
                                    <Input
                                        id="slug"
                                        value={form.data.slug}
                                        onChange={(e) => form.setData('slug', e.target.value)}
                                        placeholder="auto"
                                    />
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="position">Order</Label>
                                    <Input
                                        id="position"
                                        type="number"
                                        min={0}
                                        value={form.data.position}
                                        onChange={(e) => form.setData('position', e.target.value === '' ? '' : Number(e.target.value))}
                                    />
                                </div>
                            </div>
                            <InputError message={form.errors.slug} />
                            <div className="space-y-1.5">
                                <Label htmlFor="icon">Sidebar icon</Label>
                                <div className="flex items-center gap-2">
                                    <span className="bg-muted grid size-10 shrink-0 place-items-center rounded-md border">
                                        <KbIcon name={form.data.icon} className="size-4" />
                                    </span>
                                    <Input
                                        id="icon"
                                        value={form.data.icon}
                                        onChange={(e) => form.setData('icon', e.target.value)}
                                        placeholder="Optional, e.g. mail"
                                    />
                                </div>
                            </div>
                        </div>
                    </Panel>

                    {editing && feedback && (feedback.helpful > 0 || feedback.unhelpful > 0) && (
                        <Panel title="Feedback">
                            <div className="flex gap-6 text-sm">
                                <span className="flex items-center gap-1.5">
                                    <ThumbsUp className="size-4 text-green-600" /> {feedback.helpful} helpful
                                </span>
                                <span className="flex items-center gap-1.5">
                                    <ThumbsDown className="size-4 text-red-500" /> {feedback.unhelpful} not
                                </span>
                            </div>
                        </Panel>
                    )}

                    {editing && revisions.length > 0 && (
                        <Panel
                            title={
                                <span className="flex items-center gap-2">
                                    <History className="size-4" /> History
                                </span>
                            }
                        >
                            <ul className="-my-1 max-h-72 space-y-1 overflow-y-auto">
                                {revisions.map((revision, i) => (
                                    <li key={revision.id} className="group flex items-center gap-2 py-1 text-sm">
                                        {revision.source === 'mcp' ? (
                                            <Bot className="size-3.5 shrink-0 text-violet-500" />
                                        ) : (
                                            <span className="bg-muted-foreground/40 mx-1 size-1.5 shrink-0 rounded-full" />
                                        )}
                                        <div className="min-w-0 flex-1">
                                            <div className="truncate">{revision.user ?? (revision.source === 'mcp' ? 'AI' : 'Unknown')}</div>
                                            <div className="text-muted-foreground text-xs">
                                                {timeAgo(revision.created_at)}
                                                {revision.source === 'mcp' && ' · via MCP'}
                                                {i === 0 && ' · current'}
                                            </div>
                                        </div>
                                        {i > 0 && (
                                            <button
                                                type="button"
                                                onClick={() => restore(revision)}
                                                className="text-muted-foreground hover:text-foreground rounded p-1 opacity-0 group-hover:opacity-100 focus:opacity-100"
                                                title="Restore this version"
                                            >
                                                <RotateCcw className="size-3.5" />
                                            </button>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        </Panel>
                    )}

                    {editing && (
                        <Button type="button" variant="ghost" className="text-destructive w-full" onClick={destroy}>
                            <Trash2 /> Delete guide
                        </Button>
                    )}
                </aside>
            </form>
        </AppLayout>
    );
}
