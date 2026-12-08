import { GuideContent } from '@/components/kb/guide-content';
import { TableOfContents } from '@/components/kb/table-of-contents';
import PortalLayout from '@/layouts/portal-layout';
import { cn } from '@/lib/utils';
import { type PortalShell, type TocItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Link2, ThumbsDown, ThumbsUp } from 'lucide-react';
import { useState } from 'react';

interface Neighbour {
    id: number;
    title: string;
    url: string;
    collection: string;
}

interface Props extends PortalShell {
    guide: {
        id: number;
        title: string;
        description?: string | null;
        html: string;
        toc: TocItem[];
        url: string;
        collection: { title: string; slug: string };
        breadcrumbs: { title: string; url: string }[];
        children: { title: string; description?: string | null; url: string }[];
        updated_at: string;
        feedback: boolean | null;
    };
    previous: Neighbour | null;
    next: Neighbour | null;
}

const dateFormat = new Intl.DateTimeFormat(undefined, { day: 'numeric', month: 'long', year: 'numeric' });

function Feedback({ guide }: { guide: Props['guide'] }) {
    const [value, setValue] = useState<boolean | null>(guide.feedback);

    const send = (helpful: boolean) => {
        setValue(helpful);
        router.post(`${guide.url}/feedback`, { helpful }, { preserveScroll: true, preserveState: true });
    };

    return (
        <div className="flex flex-wrap items-center gap-3">
            <span className="text-muted-foreground text-sm">Was this helpful?</span>
            <div className="flex gap-1">
                {[true, false].map((helpful) => {
                    const Icon = helpful ? ThumbsUp : ThumbsDown;
                    return (
                        <button
                            key={String(helpful)}
                            type="button"
                            onClick={() => send(helpful)}
                            aria-pressed={value === helpful}
                            aria-label={helpful ? 'Yes' : 'No'}
                            className={cn(
                                'grid size-8 place-items-center rounded-full border transition-colors',
                                value === helpful ? 'border-kb bg-kb-soft text-kb' : 'text-muted-foreground hover:text-foreground hover:bg-accent',
                            )}
                        >
                            <Icon className="size-3.5" />
                        </button>
                    );
                })}
            </div>
        </div>
    );
}

export default function Guide({ guide, previous, next, ...shell }: Props) {
    const [copied, setCopied] = useState(false);

    const copyLink = () => {
        navigator.clipboard?.writeText(window.location.origin + guide.url).then(() => {
            setCopied(true);
            window.setTimeout(() => setCopied(false), 1500);
        });
    };

    return (
        <PortalLayout shell={shell}>
            <Head title={guide.title} />

            <div className="flex">
                <main className="min-w-0 flex-1 px-6 py-10 sm:px-10 xl:px-14">
                    <article className="mx-auto max-w-3xl">
                        <nav className="text-kb mb-3 flex flex-wrap items-center gap-1.5 text-sm font-medium" aria-label="Breadcrumb">
                            <span>{guide.collection.title}</span>
                            {guide.breadcrumbs.map((crumb) => (
                                <span key={crumb.url} className="flex items-center gap-1.5">
                                    <ChevronRight className="text-muted-foreground size-3.5" />
                                    <Link href={crumb.url} className="hover:underline">
                                        {crumb.title}
                                    </Link>
                                </span>
                            ))}
                        </nav>

                        <header className="mb-10 border-b pb-8">
                            <div className="flex items-start gap-4">
                                <h1 className="flex-1 text-3xl font-bold tracking-tight text-balance sm:text-4xl">{guide.title}</h1>
                                <button
                                    type="button"
                                    onClick={copyLink}
                                    className="text-muted-foreground hover:text-foreground hover:bg-accent mt-1 hidden items-center gap-1.5 rounded-md border px-2.5 py-1.5 text-xs sm:flex"
                                >
                                    <Link2 className="size-3.5" />
                                    {copied ? 'Copied' : 'Copy link'}
                                </button>
                            </div>
                            {guide.description && <p className="text-muted-foreground mt-3 text-lg">{guide.description}</p>}
                        </header>

                        {guide.html ? <GuideContent html={guide.html} /> : <p className="text-muted-foreground">This guide has no content yet.</p>}

                        {guide.children.length > 0 && (
                            <section className="mt-12 grid gap-3 sm:grid-cols-2">
                                {guide.children.map((child) => (
                                    <Link key={child.url} href={child.url} className="hover:border-kb/50 rounded-xl border p-4 transition-colors">
                                        <div className="font-medium">{child.title}</div>
                                        {child.description && <div className="text-muted-foreground mt-1 text-sm">{child.description}</div>}
                                    </Link>
                                ))}
                            </section>
                        )}

                        {(previous || next) && (
                            <nav className="mt-14 grid gap-3 sm:grid-cols-2" aria-label="Previous and next">
                                {previous ? (
                                    <Link
                                        href={previous.url}
                                        className="group hover:border-kb/50 flex items-center gap-3 rounded-xl border p-4 transition-colors"
                                    >
                                        <ChevronLeft className="text-muted-foreground group-hover:text-kb size-4 shrink-0" />
                                        <div className="min-w-0">
                                            <div className="text-muted-foreground text-xs">Previous</div>
                                            <div className="truncate font-medium">{previous.title}</div>
                                        </div>
                                    </Link>
                                ) : (
                                    <span />
                                )}
                                {next && (
                                    <Link
                                        href={next.url}
                                        className="group hover:border-kb/50 flex items-center justify-end gap-3 rounded-xl border p-4 text-right transition-colors"
                                    >
                                        <div className="min-w-0">
                                            <div className="text-muted-foreground text-xs">Next</div>
                                            <div className="truncate font-medium">{next.title}</div>
                                        </div>
                                        <ChevronRight className="text-muted-foreground group-hover:text-kb size-4 shrink-0" />
                                    </Link>
                                )}
                            </nav>
                        )}

                        <footer className="mt-10 flex flex-wrap items-center justify-between gap-4 border-t pt-6">
                            <Feedback key={guide.id} guide={guide} />
                            <time className="text-muted-foreground text-sm" dateTime={guide.updated_at}>
                                Last updated {dateFormat.format(new Date(guide.updated_at))}
                            </time>
                        </footer>
                    </article>
                </main>

                <aside className="sticky top-16 hidden h-[calc(100svh-4rem)] w-64 shrink-0 overflow-y-auto py-10 pr-6 xl:block">
                    <TableOfContents items={guide.toc} />
                </aside>
            </div>
        </PortalLayout>
    );
}
