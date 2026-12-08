import { EmptyState, PageBody, PageHeader } from '@/components/admin/page';
import { KbIcon } from '@/components/kb/kb-icon';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Plus } from 'lucide-react';

interface Collection {
    id: number;
    title: string;
    slug: string;
    description?: string | null;
    icon?: string | null;
    guides_count: number;
    published_count: number;
    organisations: { id: number; name: string }[];
}

export default function CollectionsIndex({ collections }: { collections: Collection[] }) {
    const move = (collection: Collection, direction: 'up' | 'down') =>
        router.post(route('admin.collections.move', collection.id), { direction }, { preserveScroll: true });

    return (
        <AppLayout breadcrumbs={[{ title: 'Collections', href: '/admin/collections' }]}>
            <Head title="Collections" />
            <PageBody>
                <PageHeader
                    title="Collections"
                    description="Sections of the knowledge base sidebar. Share each collection with the organisations that should see it."
                    actions={
                        <Button asChild>
                            <Link href={route('admin.collections.create')}>
                                <Plus /> New collection
                            </Link>
                        </Button>
                    }
                />

                {collections.length === 0 ? (
                    <EmptyState>No collections yet. A collection is a group of guides, like “Website” or “Email”.</EmptyState>
                ) : (
                    <ul className="bg-card divide-y rounded-xl border">
                        {collections.map((collection, index) => (
                            <li key={collection.id} className="flex items-center gap-4 px-4 py-3.5">
                                <div className="flex flex-col">
                                    <button
                                        type="button"
                                        disabled={index === 0}
                                        onClick={() => move(collection, 'up')}
                                        className="text-muted-foreground hover:text-foreground rounded p-0.5 disabled:opacity-25"
                                        aria-label="Move up"
                                    >
                                        <ArrowUp className="size-3.5" />
                                    </button>
                                    <button
                                        type="button"
                                        disabled={index === collections.length - 1}
                                        onClick={() => move(collection, 'down')}
                                        className="text-muted-foreground hover:text-foreground rounded p-0.5 disabled:opacity-25"
                                        aria-label="Move down"
                                    >
                                        <ArrowDown className="size-3.5" />
                                    </button>
                                </div>
                                <span className="bg-muted grid size-9 shrink-0 place-items-center rounded-lg">
                                    <KbIcon name={collection.icon} className="size-4" />
                                </span>
                                <div className="min-w-0 flex-1">
                                    <Link href={route('admin.collections.edit', collection.id)} className="font-medium hover:underline">
                                        {collection.title}
                                    </Link>
                                    <div className="text-muted-foreground truncate text-xs">
                                        {collection.published_count} published · {collection.guides_count - collection.published_count} draft
                                        {' · '}
                                        {collection.organisations.length === 0 ? (
                                            <span className="text-amber-600">Not shared with anyone</span>
                                        ) : (
                                            collection.organisations.map((o) => o.name).join(', ')
                                        )}
                                    </div>
                                </div>
                                <Button variant="outline" size="sm" asChild>
                                    <Link href={route('admin.guides.create', { collection: collection.id })}>
                                        <Plus /> Guide
                                    </Link>
                                </Button>
                            </li>
                        ))}
                    </ul>
                )}
            </PageBody>
        </AppLayout>
    );
}
