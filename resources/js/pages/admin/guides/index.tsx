import { EmptyState, PageBody, PageHeader, StatusBadge, timeAgo } from '@/components/admin/page';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { type Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

interface GuideRow {
    id: number;
    title: string;
    slug: string;
    status: string;
    collection?: string | null;
    parent?: string | null;
    editor?: string | null;
    updated_at: string;
}

interface Props {
    guides: Paginated<GuideRow>;
    filters: { search?: string; collection?: string; status?: string };
    collections: { id: number; title: string }[];
}

export default function GuidesIndex({ guides, filters, collections }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const first = useRef(true);

    const apply = (next: Record<string, string | undefined>) =>
        router.get(route('admin.guides.index'), { ...filters, ...next }, { preserveState: true, preserveScroll: true, replace: true });

    useEffect(() => {
        if (first.current) {
            first.current = false;
            return;
        }
        const timer = window.setTimeout(() => apply({ search: search || undefined }), 300);
        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    return (
        <AppLayout breadcrumbs={[{ title: 'Guides', href: '/admin/guides' }]}>
            <Head title="Guides" />
            <PageBody>
                <PageHeader
                    title="Guides"
                    description={`${guides.total} ${guides.total === 1 ? 'guide' : 'guides'}`}
                    actions={
                        <Button asChild>
                            <Link href={route('admin.guides.create')}>
                                <Plus /> New guide
                            </Link>
                        </Button>
                    }
                />

                <div className="mb-4 flex flex-wrap gap-2">
                    <div className="relative min-w-56 flex-1">
                        <Search className="text-muted-foreground absolute top-1/2 left-3 size-4 -translate-y-1/2" />
                        <Input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Search titles and content…" className="pl-9" />
                    </div>
                    <NativeSelect
                        className="w-48"
                        value={filters.collection ?? ''}
                        onChange={(e) => apply({ collection: e.target.value || undefined, page: undefined })}
                        aria-label="Collection"
                    >
                        <option value="">All collections</option>
                        {collections.map((c) => (
                            <option key={c.id} value={c.id}>
                                {c.title}
                            </option>
                        ))}
                    </NativeSelect>
                    <NativeSelect
                        className="w-40"
                        value={filters.status ?? ''}
                        onChange={(e) => apply({ status: e.target.value || undefined, page: undefined })}
                        aria-label="Status"
                    >
                        <option value="">Any status</option>
                        <option value="published">Published</option>
                        <option value="draft">Draft</option>
                    </NativeSelect>
                </div>

                {guides.data.length === 0 ? (
                    <EmptyState>No guides found.</EmptyState>
                ) : (
                    <div className="bg-card overflow-hidden rounded-xl border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-muted-foreground text-left text-xs">
                                <tr>
                                    <th className="px-4 py-2.5 font-medium">Title</th>
                                    <th className="hidden px-4 py-2.5 font-medium md:table-cell">Collection</th>
                                    <th className="px-4 py-2.5 font-medium">Status</th>
                                    <th className="hidden px-4 py-2.5 font-medium sm:table-cell">Updated</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {guides.data.map((guide) => (
                                    <tr key={guide.id} className="hover:bg-muted/30">
                                        <td className="px-4 py-3">
                                            <Link href={route('admin.guides.edit', guide.id)} className="font-medium hover:underline">
                                                {guide.title}
                                            </Link>
                                            {guide.parent && <div className="text-muted-foreground text-xs">in {guide.parent}</div>}
                                        </td>
                                        <td className="text-muted-foreground hidden px-4 py-3 md:table-cell">{guide.collection}</td>
                                        <td className="px-4 py-3">
                                            <StatusBadge status={guide.status} />
                                        </td>
                                        <td className="text-muted-foreground hidden px-4 py-3 sm:table-cell">
                                            {timeAgo(guide.updated_at)}
                                            {guide.editor && <span className="text-xs"> · {guide.editor}</span>}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {guides.last_page > 1 && (
                    <nav className="mt-4 flex flex-wrap justify-center gap-1">
                        {guides.links.map((link, i) => (
                            <Link
                                key={i}
                                href={link.url ?? '#'}
                                preserveScroll
                                className={cn(
                                    'min-w-9 rounded-md border px-3 py-1.5 text-center text-sm',
                                    link.active && 'bg-primary text-primary-foreground',
                                    !link.url && 'pointer-events-none opacity-40',
                                )}
                                dangerouslySetInnerHTML={{ __html: link.label }}
                            />
                        ))}
                    </nav>
                )}
            </PageBody>
        </AppLayout>
    );
}
