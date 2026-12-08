import { PageBody, PageHeader, Panel, timeAgo } from '@/components/admin/page';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { Head, Link } from '@inertiajs/react';
import { Bot, Building2, FileText, FolderTree, PenLine, Plus, ThumbsDown, ThumbsUp, Users } from 'lucide-react';

interface Props {
    stats: { organisations: number; contacts: number; collections: number; published: number; drafts: number; mcp_users: number };
    recentEdits: { id: number; guide_id: number; title: string; user?: string | null; source: string; created_at: string }[];
    feedback: {
        id: number;
        guide_id: number;
        title: string;
        helpful: boolean;
        comment?: string | null;
        user?: string | null;
        organisation?: string | null;
        updated_at: string;
    }[];
}

const sourceLabel: Record<string, string> = { web: 'edited', mcp: 'edited with AI', restore: 'restored a revision of' };

export default function Dashboard({ stats, recentEdits, feedback }: Props) {
    const cards = [
        { label: 'Published guides', value: stats.published, icon: FileText, href: '/admin/guides?status=published' },
        { label: 'Drafts', value: stats.drafts, icon: PenLine, href: '/admin/guides?status=draft' },
        { label: 'Collections', value: stats.collections, icon: FolderTree, href: '/admin/collections' },
        { label: 'Organisations', value: stats.organisations, icon: Building2, href: '/admin/organisations' },
        { label: 'Client contacts', value: stats.contacts, icon: Users, href: '/admin/organisations' },
        { label: 'Using MCP', value: stats.mcp_users, icon: Bot, href: '/admin/settings' },
    ];

    return (
        <AppLayout breadcrumbs={[{ title: 'Dashboard', href: '/admin' }]}>
            <Head title="Admin" />
            <PageBody>
                <PageHeader
                    title="Dashboard"
                    description="Manage the guides your clients see."
                    actions={
                        <Button asChild>
                            <Link href={route('admin.guides.create')}>
                                <Plus /> New guide
                            </Link>
                        </Button>
                    }
                />

                <div className="mb-8 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
                    {cards.map((card) => (
                        <Link
                            key={card.label}
                            href={card.href}
                            className="bg-card hover:border-foreground/20 rounded-xl border p-4 transition-colors"
                        >
                            <card.icon className="text-muted-foreground mb-3 size-4" />
                            <div className="text-2xl font-semibold tabular-nums">{card.value}</div>
                            <div className="text-muted-foreground text-xs">{card.label}</div>
                        </Link>
                    ))}
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <Panel title="Recent edits">
                        {recentEdits.length === 0 ? (
                            <p className="text-muted-foreground text-sm">No edits yet.</p>
                        ) : (
                            <ul className="-my-2 divide-y">
                                {recentEdits.map((edit) => (
                                    <li key={edit.id} className="flex items-center gap-3 py-2.5 text-sm">
                                        {edit.source === 'mcp' ? (
                                            <Bot className="size-4 shrink-0 text-violet-500" />
                                        ) : (
                                            <PenLine className="text-muted-foreground size-4 shrink-0" />
                                        )}
                                        <div className="min-w-0 flex-1">
                                            <span className="text-muted-foreground">
                                                {edit.user ?? 'Someone'} {sourceLabel[edit.source] ?? 'edited'}{' '}
                                            </span>
                                            <Link href={route('admin.guides.edit', edit.guide_id)} className="font-medium hover:underline">
                                                {edit.title}
                                            </Link>
                                        </div>
                                        <span className="text-muted-foreground shrink-0 text-xs">{timeAgo(edit.created_at)}</span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>

                    <Panel title="Reader feedback" description="Answers to “Was this helpful?” on each guide.">
                        {feedback.length === 0 ? (
                            <p className="text-muted-foreground text-sm">No feedback yet.</p>
                        ) : (
                            <ul className="-my-2 divide-y">
                                {feedback.map((item) => (
                                    <li key={item.id} className="flex items-start gap-3 py-2.5 text-sm">
                                        {item.helpful ? (
                                            <ThumbsUp className="mt-0.5 size-4 shrink-0 text-green-600" />
                                        ) : (
                                            <ThumbsDown className="mt-0.5 size-4 shrink-0 text-red-500" />
                                        )}
                                        <div className="min-w-0 flex-1">
                                            <Link href={route('admin.guides.edit', item.guide_id)} className="font-medium hover:underline">
                                                {item.title}
                                            </Link>
                                            <div className="text-muted-foreground text-xs">
                                                {item.user}
                                                {item.organisation ? ` · ${item.organisation}` : ''}
                                            </div>
                                            {item.comment && <p className="mt-1">{item.comment}</p>}
                                        </div>
                                        <span className="text-muted-foreground shrink-0 text-xs">{timeAgo(item.updated_at)}</span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>
                </div>
            </PageBody>
        </AppLayout>
    );
}
