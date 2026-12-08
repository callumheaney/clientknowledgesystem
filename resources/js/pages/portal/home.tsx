import { KbIcon } from '@/components/kb/kb-icon';
import PortalLayout from '@/layouts/portal-layout';
import { type NavGuide, type PortalShell, type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, Clock } from 'lucide-react';

interface RecentGuide {
    id: number;
    title: string;
    description?: string | null;
    collection: string;
    url: string;
    updated_at: string;
}

interface Props extends PortalShell {
    welcome?: string | null;
    recent: RecentGuide[];
}

const countGuides = (guides: NavGuide[]): number => guides.reduce((total, g) => total + 1 + countGuides(g.children), 0);

const dateFormat = new Intl.DateTimeFormat(undefined, { day: 'numeric', month: 'short', year: 'numeric' });

export default function Home({ welcome, recent, ...shell }: Props) {
    const { auth } = usePage<SharedData>().props;
    const firstName = auth.user.name.split(' ')[0];

    return (
        <PortalLayout shell={shell}>
            <Head title={`${shell.organisation.name} knowledge base`} />

            <main className="mx-auto max-w-5xl px-6 py-12 lg:px-12">
                <p className="text-kb mb-2 text-sm font-semibold">Knowledge base</p>
                <h1 className="text-3xl font-bold tracking-tight sm:text-4xl">Hi {firstName}, how can we help?</h1>
                <p className="text-muted-foreground mt-3 max-w-2xl text-lg">
                    {welcome || `Guides and documentation for ${shell.organisation.name}. Browse a topic below or press Ctrl K to search.`}
                </p>

                {shell.navigation.length > 0 ? (
                    <section className="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {shell.navigation.map((collection) => (
                            <Link
                                key={collection.id}
                                href={collection.guides[0]?.url ?? '/'}
                                className="group hover:border-kb/50 bg-card relative flex flex-col rounded-xl border p-5 transition-all hover:shadow-sm"
                            >
                                <span className="bg-kb-soft text-kb mb-4 grid size-10 place-items-center rounded-lg">
                                    <KbIcon name={collection.icon} className="size-5" />
                                </span>
                                <h2 className="font-semibold">{collection.title}</h2>
                                {collection.description && <p className="text-muted-foreground mt-1 text-sm">{collection.description}</p>}
                                <ul className="text-muted-foreground mt-4 space-y-1 text-sm">
                                    {collection.guides.slice(0, 4).map((guide) => (
                                        <li key={guide.id} className="truncate">
                                            {guide.title}
                                        </li>
                                    ))}
                                </ul>
                                <span className="text-kb mt-auto flex items-center gap-1 pt-4 text-sm font-medium">
                                    {countGuides(collection.guides)} {countGuides(collection.guides) === 1 ? 'guide' : 'guides'}
                                    <ArrowRight className="size-3.5 transition-transform group-hover:translate-x-0.5" />
                                </span>
                            </Link>
                        ))}
                    </section>
                ) : (
                    <div className="text-muted-foreground mt-12 rounded-xl border border-dashed p-10 text-center">
                        No guides have been published for {shell.organisation.name} yet.
                    </div>
                )}

                {recent.length > 0 && (
                    <section className="mt-14">
                        <h2 className="mb-4 flex items-center gap-2 text-sm font-semibold">
                            <Clock className="text-muted-foreground size-4" />
                            Recently updated
                        </h2>
                        <ul className="divide-y rounded-xl border">
                            {recent.map((guide) => (
                                <li key={guide.id}>
                                    <Link href={guide.url} className="hover:bg-accent/60 flex items-center gap-4 px-5 py-3.5 transition-colors">
                                        <div className="min-w-0 flex-1">
                                            <div className="truncate font-medium">{guide.title}</div>
                                            <div className="text-muted-foreground truncate text-sm">
                                                {guide.collection}
                                                {guide.description ? ` · ${guide.description}` : ''}
                                            </div>
                                        </div>
                                        <time className="text-muted-foreground hidden shrink-0 text-sm sm:block" dateTime={guide.updated_at}>
                                            {dateFormat.format(new Date(guide.updated_at))}
                                        </time>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </main>
        </PortalLayout>
    );
}
